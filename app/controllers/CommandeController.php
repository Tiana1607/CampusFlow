<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Commande;
use app\models\Journal;
use app\models\User;
use app\utils\Session;
use flight\Engine;
use DateTimeImmutable;

class CommandeController
{
    private const PER_PAGE = 15;

    private const ORDER_STATUSES = ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'];

    private const PAYMENT_STATUSES = ['a_payer', 'paye', 'annule'];

    protected Engine $app;

    private User $users;

    private Commande $commandes;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->users = new User($db);
        $this->commandes = new Commande($db);
        $this->journal = new Journal($db);
    }

    public function catalogue(): void
    {
        $user = $this->requireStudent();
        if ($user === null) {
            return;
        }

        $values = [];
        $token = $this->app->request()->query->quote_token ?? '';
        $quote = is_string($token) ? ($this->quotesForSession()[$token] ?? null) : null;
        if (is_array($quote)
            && (int) ($quote['user_id'] ?? 0) === (int) $user['id']
            && (int) ($quote['expires_at'] ?? 0) >= time()
        ) {
            $values = $this->quantitiesFromQuote($quote['lines'] ?? []);
        }

        $this->render('commandes/catalogue', [
            'user' => $user,
            'products' => $this->commandes->availableProducts((int) $user['id']),
            'values' => $values,
            'errors' => [],
        ]);
    }

    public function preview(): void
    {
        $user = $this->requireStudent();
        if ($user === null) {
            return;
        }

        $products = $this->commandes->availableProducts((int) $user['id']);
        $quantities = $this->postedQuantities();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderCatalogue($user, $products, $quantities, [
                '_form' => 'Votre session a expiré. Vérifiez votre sélection puis réessayez.',
            ]);
            return;
        }

        $quote = $this->buildQuote($products, $quantities);
        if ($quote['errors'] !== []) {
            $this->renderCatalogue($user, $products, $quantities, $quote['errors']);
            return;
        }

        $token = bin2hex(random_bytes(24));
        $quotes = $this->quotesForSession();
        $quotes[$token] = [
            'user_id' => (int) $user['id'],
            'expires_at' => time() + 900,
            'lines' => array_map(
                static fn(array $line): array => [
                    'product_id' => $line['product_id'],
                    'quantity' => $line['quantity'],
                    'price' => $line['price'],
                ],
                $quote['lines']
            ),
        ];
        while (count($quotes) > 5) {
            array_shift($quotes);
        }
        Session::set('_commandes_quotes', $quotes);

        $this->render('commandes/checkout', [
            'user' => $user,
            'lines' => $quote['lines'],
            'total' => $quote['total'],
            'quoteToken' => $token,
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $user = $this->requireStudent();
        if ($user === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Votre commande n’a pas été créée.');
            $this->app->redirect(BASE_URL . '/commandes/nouvelle');
            return;
        }

        $token = $this->app->request()->data->quote_token ?? '';
        $quotes = $this->quotesForSession();
        $quote = is_string($token) ? ($quotes[$token] ?? null) : null;

        if (!is_array($quote)
            || (int) ($quote['user_id'] ?? 0) !== (int) $user['id']
            || (int) ($quote['expires_at'] ?? 0) < time()
        ) {
            Session::flash('error', 'Cette validation a expiré. Merci de vérifier à nouveau votre panier.');
            $this->app->redirect(BASE_URL . '/commandes/nouvelle');
            return;
        }

        $montant = 0;
        foreach ($quote['lines'] ?? [] as $line) {
            $montant += (int) ($line['quantity'] ?? 0) * (int) ($line['price'] ?? 0);
        }
        $erreurs = Commande::valider([
            'client' => trim((string) ($user['prenom'] ?? '') . ' ' . (string) ($user['nom'] ?? '')),
            'montant' => $montant,
            'statut' => 'en_attente',
            'date_cmd' => date('Y-m-d'),
        ]);
        if ($erreurs !== []) {
            $champ = array_key_first($erreurs);
            Session::flash('error', $champ . ' : ' . $erreurs[$champ]);
            $this->app->redirect(BASE_URL . '/commandes/nouvelle');
            return;
        }

        $result = $this->commandes->createFromQuote((int) $user['id'], $quote['lines'] ?? []);
        if (!$result['ok']) {
            unset($quotes[$token]);
            Session::set('_commandes_quotes', $quotes);

            $message = $result['reason'] === 'catalogue_changed'
                ? 'Un article n’est plus disponible ou son tarif a changé. Vérifiez à nouveau votre sélection.'
                : 'La sélection n’est pas valide. Merci de vérifier les quantités.';
            $this->renderCatalogue(
                $user,
                $this->commandes->availableProducts((int) $user['id']),
                $this->quantitiesFromQuote($quote['lines'] ?? []),
                ['_form' => $message]
            );
            return;
        }

        unset($quotes[$token]);
        Session::set('_commandes_quotes', $quotes);
        Session::flash('success', 'Commande créée. Réglez-la en espèces au guichet pour recevoir votre billet ou justificatif.');
        $this->app->redirect(BASE_URL . '/commandes/' . (int) $result['id']);
    }

    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $query = $this->app->request()->query;
        $page = max(1, (int) ($query->page ?? 1));

        if ($user['role'] === 'etudiant') {
            $result = $this->commandes->paginateForStudent((int) $user['id'], $page, self::PER_PAGE);
            $this->render('commandes/index', [
                'user' => $user,
                'orders' => $result['items'],
                'total' => $result['total'],
                'page' => $result['page'],
                'pages' => $result['pages'],
                'manager' => false,
                'filters' => [],
            ]);
            return;
        }

        if (!in_array($user['role'], ['responsable', 'admin'], true)) {
            $this->forbidden();
            return;
        }

        $requestedMode = (string) ($query->mode ?? '');
        $mode = in_array($requestedMode, ['corbeille', 'toutes'], true) ? $requestedMode : 'liste';
        $filters = [
            'q' => trim((string) ($query->q ?? '')),
            'statut' => (string) ($query->statut ?? ''),
            'paiement' => (string) ($query->paiement ?? ''),
            'type' => (string) ($query->type ?? ''),
            'mode' => $mode,
            'tri' => (string) ($query->tri ?? 'date'),
            'ordre' => (string) ($query->ordre ?? 'desc'),
            'date_debut' => $this->normalizeDate($query->date_debut ?? ''),
            'date_fin' => $this->normalizeDate($query->date_fin ?? ''),
            'page' => $page,
        ];
        if (!in_array($filters['statut'], self::ORDER_STATUSES, true)) {
            $filters['statut'] = '';
        }
        if (!in_array($filters['paiement'], self::PAYMENT_STATUSES, true)) {
            $filters['paiement'] = '';
        }
        if (!in_array($filters['type'], ['service', 'billet'], true)) {
            $filters['type'] = '';
        }
        if (!in_array($filters['tri'], ['date', 'total', 'etudiant', 'statut'], true)) {
            $filters['tri'] = 'date';
        }
        if (!in_array($filters['ordre'], ['asc', 'desc'], true)) {
            $filters['ordre'] = 'desc';
        }

        $result = $this->commandes->paginateAll($filters, self::PER_PAGE);
        $filters['page'] = $result['page'];
        $this->render('commandes/index', [
            'user' => $user,
            'orders' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'manager' => true,
            'filters' => $filters,
        ]);
    }

    public function show(string $id): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }

        if ($user['role'] === 'etudiant') {
            $order = $this->commandes->findForStudent((int) $id, (int) $user['id']);
            $manager = false;
        } elseif (in_array($user['role'], ['responsable', 'admin'], true)) {
            $order = $this->commandes->findForManager((int) $id);
            $manager = true;
        } else {
            $this->forbidden();
            return;
        }

        if ($order === null) {
            $this->notFound();
            return;
        }

        $history = array_reverse($this->journal->forObject('commande', (int) $id, null));
        $this->render('commandes/show', [
            'user' => $user,
            'order' => $order,
            'history' => $history,
            'manager' => $manager,
        ]);
    }

    public function confirmPayment(string $id): void
    {
        $user = $this->requireManager();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Le paiement n’a pas été confirmé.');
            $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
            return;
        }

        $result = $this->commandes->confirmPayment((int) $id, (int) $user['id']);
        if (!$result['ok']) {
            $messages = [
                'not_found' => 'Cette commande est introuvable.',
                'already_processed' => 'Le paiement de cette commande a déjà été traité.',
                'event_unavailable' => 'Un événement associé n’est plus disponible. Le paiement reste à confirmer.',
                'event_full' => 'Il n’y a plus de place pour ce billet. Le paiement reste à confirmer.',
                'already_registered' => 'Cet étudiant est déjà inscrit à l’événement. Le paiement reste à confirmer.',
            ];
            Session::flash('error', $messages[$result['reason']] ?? 'Le paiement n’a pas pu être confirmé.');
            $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
            return;
        }

        Session::flash('success', 'Paiement confirmé. Le responsable est enregistré dans l’historique de la commande.');
        $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
    }

    public function updateStatus(string $id): void
    {
        $user = $this->requireManager();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Le statut n’a pas été modifié.');
            $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
            return;
        }

        $status = (string) ($this->app->request()->data->statut ?? '');
        if (!in_array($status, self::ORDER_STATUSES, true)) {
            Session::flash('error', 'Le statut choisi est invalide.');
            $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
            return;
        }

        $comment = trim((string) ($this->app->request()->data->commentaire ?? ''));
        $result = $this->commandes->transitionStatut((int) $id, (int) $user['id'], $status, $comment);
        Session::flash(($result['ok'] ?? false) ? 'success' : 'error', (string) ($result['message'] ?? 'Le statut n’a pas pu être modifié.'));
        $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
    }

    public function softDelete(string $id): void
    {
        $user = $this->requireManager();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. La commande n’a pas été déplacée.');
            $this->app->redirect(BASE_URL . '/commandes/' . (int) $id);
            return;
        }

        $result = $this->commandes->softDelete((int) $id, (int) $user['id']);
        Session::flash(($result['ok'] ?? false) ? 'success' : 'error', (string) ($result['message'] ?? 'La commande n’a pas pu être déplacée.'));
        $this->app->redirect(BASE_URL . '/commandes');
    }

    public function restore(string $id): void
    {
        $user = $this->requireManager();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. La commande n’a pas été restaurée.');
            $this->app->redirect(BASE_URL . '/commandes?mode=corbeille');
            return;
        }

        $result = $this->commandes->restore((int) $id, (int) $user['id']);
        Session::flash(($result['ok'] ?? false) ? 'success' : 'error', (string) ($result['message'] ?? 'La commande n’a pas pu être restaurée.'));
        $this->app->redirect(BASE_URL . '/commandes?mode=corbeille');
    }

    private function buildQuote(array $products, array $quantities): array
    {
        $byId = [];
        foreach ($products as $product) {
            $byId[(int) $product['id']] = $product;
        }

        $errors = ['products' => []];
        $lines = [];
        $total = 0;

        if (count($quantities) > 100) {
            return ['lines' => [], 'total' => 0, 'errors' => ['_form' => 'La sélection contient trop d’articles.']];
        }

        foreach ($quantities as $rawId => $rawQuantity) {
            $id = (string) $rawId;
            if (!ctype_digit($id) || (int) $id < 1 || !is_scalar($rawQuantity)) {
                $errors['_form'] = 'La sélection contient une valeur invalide.';
                continue;
            }

            $quantityText = trim((string) $rawQuantity);
            if ($quantityText === '' || !ctype_digit($quantityText)) {
                $errors['products'][(int) $id] = 'Saisissez une quantité entière valide.';
                continue;
            }
            $quantity = (int) $quantityText;
            if ($quantity === 0) {
                continue;
            }

            $product = $byId[(int) $id] ?? null;
            if ($product === null) {
                $errors['products'][(int) $id] = 'Cet article n’est plus disponible.';
                continue;
            }

            if ($product['type'] === 'billet' && $quantity !== 1) {
                $errors['products'][(int) $id] = 'Un seul billet par étudiant et par événement.';
                continue;
            }
            if ($quantity > 99) {
                $errors['products'][(int) $id] = 'La quantité maximale pour un service est de 99.';
                continue;
            }

            $price = (int) $product['prix'];
            if ($price > intdiv(PHP_INT_MAX, $quantity)) {
                $errors['products'][(int) $id] = 'Le montant de cette ligne est trop élevé.';
                continue;
            }
            $lineTotal = $price * $quantity;
            if ($total > PHP_INT_MAX - $lineTotal) {
                $errors['products'][(int) $id] = 'Le montant de cette ligne est trop élevé.';
                continue;
            }

            $lines[] = [
                'product_id' => (int) $product['id'],
                'name' => (string) $product['nom'],
                'description' => (string) ($product['description'] ?? ''),
                'type' => (string) $product['type'],
                'category' => (string) $product['categorie'],
                'quantity' => $quantity,
                'price' => $price,
                'line_total' => $lineTotal,
                'event_title' => (string) ($product['evenement_titre'] ?? ''),
            ];
            $total += $lineTotal;
        }

        if ($lines === [] && $errors['products'] === []) {
            $errors['_form'] = 'Choisissez au moins un service ou un billet.';
        }
        if ($errors['products'] === []) {
            unset($errors['products']);
        }

        return ['lines' => $lines, 'total' => $total, 'errors' => $errors];
    }

    private function postedQuantities(): array
    {
        $quantities = $this->app->request()->data->quantites ?? [];
        if (is_object($quantities)) {
            $quantities = (array) $quantities;
        }

        return is_array($quantities) ? $quantities : [];
    }

    private function quantitiesFromQuote(array $lines): array
    {
        $quantities = [];
        foreach ($lines as $line) {
            $quantities[(int) ($line['product_id'] ?? 0)] = (string) ($line['quantity'] ?? 0);
        }

        return $quantities;
    }

    private function quotesForSession(): array
    {
        $quotes = Session::get('_commandes_quotes', []);
        if (!is_array($quotes)) {
            return [];
        }
        foreach ($quotes as $token => $quote) {
            if (!is_array($quote) || (int) ($quote['expires_at'] ?? 0) < time()) {
                unset($quotes[$token]);
            }
        }

        return $quotes;
    }

    private function renderCatalogue(array $user, array $products, array $values, array $errors): void
    {
        $this->render('commandes/catalogue', [
            'user' => $user,
            'products' => $products,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    private function requireUser(): ?array
    {
        $stored = Session::user();
        if ($stored === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        $user = $this->users->findById((int) ($stored['id'] ?? 0));
        if ($user === null) {
            Session::remove('user');
            Session::flash('error', 'Votre session a expiré. Veuillez vous reconnecter.');
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }
        Session::refresh($user);

        return $user;
    }

    private function requireStudent(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && $user['role'] !== 'etudiant') {
            $this->forbidden();
            return null;
        }

        return $user;
    }

    private function requireManager(): ?array
    {
        $user = $this->requireUser();
        if ($user !== null && !in_array($user['role'], ['responsable', 'admin'], true)) {
            $this->forbidden();
            return null;
        }

        return $user;
    }

    private function csrfValid(): bool
    {
        $token = $this->app->request()->data->_token ?? '';

        return is_string($token) && Session::verifyCsrf($token);
    }

    private function normalizeDate(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
    }

    private function render(string $view, array $data): void
    {
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();
        $this->app->render($view, $data);
    }

    private function forbidden(): void
    {
        $this->app->response()->status(403);
        $this->app->render('errors/403');
    }

    private function notFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
