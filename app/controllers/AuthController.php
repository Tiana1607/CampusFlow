<?php
namespace app\controllers;

use app\models\Cours;
use app\models\EmailBloque;
use app\models\Journal;
use app\models\LoginAttempt;
use app\models\Notification;
use app\models\Parametre;
use app\models\TableauDeBord;
use app\models\Token;
use app\models\User;
use app\utils\EmailCooldown;
use app\utils\Mailer;
use app\utils\MailTemplates;
use app\utils\Session;
use flight\Engine;
use PDOException;

class AuthController
{
    private const MAX_ATTEMPTS = 5;
    private const BLOCK_MINUTES = 10;

    private const DASHBOARDS = [
        'etudiant' => '/espace-etudiant',
        'responsable' => '/espace-responsable',
        'admin' => '/espace-administrateur',
    ];

    protected Engine $app;

    private User $users;

    private LoginAttempt $attempts;

    private Notification $notifications;

    private Cours $cours;

    private TableauDeBord $dashboards;

    private Parametre $parametres;

    private Token $tokens;

    private EmailBloque $emailsBloques;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->attempts = new LoginAttempt($db);
        $this->notifications = new Notification($db);
        $this->cours = new Cours($db);
        $this->dashboards = new TableauDeBord($db);
        $this->parametres = new Parametre($db);
        $this->tokens = new Token($db);
        $this->emailsBloques = new EmailBloque($db);
        $this->journal = new Journal($db);
    }

    public function index(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function showLogin(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $this->renderLogin(null, '');
    }

    public function login(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderLogin('Votre session a expiré. Merci de réessayer.', '');
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');

        if ($email === '' || $password === '') {
            $this->renderLogin('Veuillez remplir tous les champs.', $email);
            return;
        }

        $maxTentatives = min(20, max(3, $this->parametres->int('tentatives_max', self::MAX_ATTEMPTS)));
        $blocage = min(120, max(1, $this->parametres->int('duree_blocage_min', self::BLOCK_MINUTES)));

        if ($this->attempts->countRecent($email, $blocage) >= $maxTentatives) {
            $this->renderLogin(
                'Trop de tentatives. Réessayez dans ' . $blocage . ' minute' . ($blocage > 1 ? 's' : '') . '.',
                $email
            );
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['mot_de_passe_hash'])) {
            $this->attempts->record($email, $this->app->request()->ip ?: null);
            $this->renderLogin('Identifiants incorrects.', $email);
            return;
        }

        $this->attempts->clear($email);

        if ($this->emailsBloques->isBlocked((string) $user['email'])) {
            $this->renderLogin(
                null,
                $email,
                'Votre compte est bloqué. Contactez l’administration.'
            );
            return;
        }

        if (($user['email_verified_at'] ?? null) === null) {
            $this->renderLogin(
                null,
                $email,
                'Votre adresse e-mail n’est pas encore confirmée. Consultez votre boîte de réception ou renvoyez l’e-mail de confirmation.'
            );
            return;
        }

        if (($user['statut'] ?? '') === 'en_attente') {
            $this->renderLogin(
                null,
                $email,
                'Votre compte est en attente de validation par un administrateur.'
            );
            return;
        }

        if (($user['statut'] ?? '') === 'refuse') {
            $this->renderLogin(
                null,
                $email,
                'Votre demande de compte a été refusée. Contactez l’administration.'
            );
            return;
        }

        if ((int) $user['actif'] !== 1) {
            $this->renderLogin(
                null,
                $email,
                'Votre compte est désactivé. Contactez l’administration.'
            );
            return;
        }

        Session::login($user);
        Session::flash('success', 'Connexion réussie.');

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function showRegister(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $this->renderRegister(null, [
            'nom' => '',
            'prenom' => '',
            'email' => '',
        ]);
    }

    public function register(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $old = [
            'nom' => trim((string) ($this->app->request()->data->nom ?? '')),
            'prenom' => trim((string) ($this->app->request()->data->prenom ?? '')),
            'email' => strtolower(trim((string) ($this->app->request()->data->email ?? ''))),
        ];

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderRegister('Votre session a expiré. Merci de réessayer.', $old);
            return;
        }

        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        $error = $this->validateRegistration($old, $password, $confirmation);

        if ($error !== null) {
            $this->renderRegister($error, $old);
            return;
        }

        try {
            $userId = $this->users->createPending(
                $old['nom'],
                $old['prenom'],
                $old['email'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        } catch (PDOException $e) {
            $this->renderRegister('Cette adresse e-mail est déjà utilisée.', $old);
            return;
        }

        $this->attempts->clear($old['email']);

        $token = $this->tokens->create($userId, 'inscription', null, $this->emailTokenTtl());

        $mail = MailTemplates::verification(
            $old['prenom'],
            absolute_url('/verifier-email?token=' . urlencode($token))
        );

        $sent = Mailer::send($old['email'], $mail['subject'], $mail['html'], $mail['text']);

        $this->journal->log(
            $userId,
            'inscription_demandee',
            'user',
            $userId,
            'Inscription créée pour ' . $old['email'] . ' — en attente de confirmation e-mail'
        );

        if (!$sent) {
            Session::flash(
                'error',
                'Votre compte a été créé, mais l’e-mail de confirmation n’a pas pu être envoyé. Utilisez « Renvoyer l’e-mail ».'
            );
        }

        Session::set('_pending_email', $old['email']);

        // L'e-mail initial vient d'être envoyé : on démarre le cooldown de renvoi.
        EmailCooldown::start();

        $this->app->redirect(BASE_URL . '/inscription-en-attente');
    }

    public function showPending(): void
    {
        $email = Session::get('_pending_email');
        Session::remove('_pending_email');

        $this->app->render('auth/register-pending', [
            'email' => is_string($email) ? $email : '',
            'cooldown' => EmailCooldown::remaining(),
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    public function dashboardEtudiant(): void
    {
        $this->renderDashboard('etudiant');
    }

    public function dashboardResponsable(): void
    {
        $this->renderDashboard('responsable');
    }

    public function dashboardAdmin(): void
    {
        $this->renderDashboard('admin');
    }

    public function logout(): void
    {
        $token = (string) ($this->app->request()->data->_token ?? '');

        if (!Session::verifyCsrf($token)) {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return;
        }

        Session::destroy();
        Session::start();
        Session::flash('success', 'Vous êtes déconnecté.');

        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function currentUser(): ?array
    {
        $stored = Session::user();

        if ($stored === null) {
            return null;
        }

        $user = $this->users->findById((int) $stored['id']);

        if ($user === null) {
            Session::remove('user');
            Session::flash('error', 'Votre session a expiré. Veuillez vous reconnecter.');

            return null;
        }

        Session::refresh($user);

        return $user;
    }

    private function csrfValid(): bool
    {
        $token = (string) ($this->app->request()->data->_token ?? '');

        return Session::verifyCsrf($token);
    }

    private function validateRegistration(array $old, string $password, string $confirmation): ?string
    {
        if ($old['nom'] === '' || $old['prenom'] === '' || $old['email'] === '') {
            return 'Veuillez remplir tous les champs.';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }

        if ($this->emailsBloques->isBlocked($old['email'])) {
            return 'Cette adresse e-mail ne peut pas être utilisée.';
        }

        if ($this->users->emailExists($old['email'])) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        if (strlen($password) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $confirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        return null;
    }

    private function renderDashboard(string $role): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if ($user['role'] !== $role) {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return;
        }

        $counts = $this->dashboards->counts();
        $userId = (int) $user['id'];
        $groupe = trim((string) ($user['groupe'] ?? ''));

        $data = [
            'user' => $user,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
            'annonces' => $this->dashboards->recentAnnonces(4),
            'evenements' => $this->dashboards->upcomingEvenements(3),
            'nonLues' => $this->notifications->unreadCount($userId),
        ];

        if ($role === 'etudiant') {
            $data['cours'] = $groupe !== '' ? $this->cours->upcomingForGroup($groupe, 5) : [];
            $data['coursAVenir'] = $groupe !== '' ? $this->cours->countUpcomingForGroup($groupe) : 0;
            $data['groupe'] = $groupe;
            $data['stats'] = [
                [
                    'label' => 'Cours à venir',
                    'value' => $data['coursAVenir'],
                    'icon' => 'clock',
                    'tone' => 'sun',
                    'hint' => $groupe !== '' ? 'Groupe ' . $groupe : 'Aucun groupe',
                ],
                [
                    'label' => 'Annonces publiées',
                    'value' => $counts['annonces_publiees'],
                    'icon' => 'megaphone',
                    'tone' => 'cyan',
                    'hint' => 'Sur la plateforme',
                ],
                [
                    'label' => 'Événements à venir',
                    'value' => $counts['evenements_a_venir'],
                    'icon' => 'calendar',
                    'tone' => 'amber',
                    'hint' => 'Cette période',
                ],
                [
                    'label' => 'Notifications',
                    'value' => $data['nonLues'],
                    'icon' => 'bell',
                    'tone' => 'pink',
                    'hint' => 'Non lues',
                ],
            ];
        }

        if ($role === 'responsable') {
            $data['cours'] = $this->cours->upcoming(5);
            $data['coursAVenir'] = $counts['cours_a_venir'];
            $data['peutGererPlanning'] = (int) ($user['peut_gerer_planning'] ?? 0) === 1;
            $data['stats'] = [
                [
                    'label' => 'Cours à venir',
                    'value' => $counts['cours_a_venir'],
                    'icon' => 'clock',
                    'tone' => 'sun',
                    'hint' => 'Emploi du temps',
                ],
                [
                    'label' => 'Signalements en cours',
                    'value' => $counts['signalements_en_cours'],
                    'icon' => 'alert',
                    'tone' => 'amber',
                    'hint' => 'À suivre',
                ],
                [
                    'label' => 'Événements à venir',
                    'value' => $counts['evenements_a_venir'],
                    'icon' => 'calendar',
                    'tone' => 'cyan',
                    'hint' => 'Publiés',
                ],
                [
                    'label' => 'Demandes en attente',
                    'value' => $counts['demandes_en_attente'],
                    'icon' => 'file',
                    'tone' => 'pink',
                    'hint' => 'Étudiantes',
                ],
            ];
        }

        if ($role === 'admin') {
            $maintenant = date('d/m/Y H:i');
            $data['cours'] = $this->cours->upcoming(5);
            $data['inscriptions'] = $this->dashboards->inscriptionsParMois(6);
            $data['roles'] = $this->dashboards->usersByRole();
            $data['signalements'] = $this->dashboards->signalementsParStatut();
            $data['comptesEnAttente'] = $this->dashboards->pendingAccounts(5);
            $data['demandesCompte'] = $this->dashboards->pendingDemandes(5);
            $data['commandesStats'] = $this->dashboards->commandesStats();
            $data['recettesCommandes'] = $this->dashboards->recettesParMois(6);
            $data['produitsDemandes'] = $this->dashboards->produitsPlusDemandes(5);
            $data['comptesEnAttenteTotal'] = $counts['comptes_en_attente'];
            $data['demandesCompteTotal'] = $counts['demandes_compte_en_attente'];
            $data['stats'] = [
                [
                    'label' => 'Utilisateurs actifs',
                    'value' => $counts['utilisateurs'],
                    'icon' => 'users',
                    'tone' => 'sun',
                    'hint' => 'Comptes approuvés',
                    'calcul' => $maintenant,
                ],
                [
                    'label' => 'Annonces publiées',
                    'value' => $counts['annonces_publiees'],
                    'icon' => 'megaphone',
                    'tone' => 'cyan',
                    'hint' => 'Visibles sur la plateforme',
                    'calcul' => $maintenant,
                ],
                [
                    'label' => 'Événements à venir',
                    'value' => $counts['evenements_a_venir'],
                    'icon' => 'calendar',
                    'tone' => 'amber',
                    'hint' => 'Publiés',
                    'calcul' => $maintenant,
                ],
                [
                    'label' => 'Demandes en attente',
                    'value' => $counts['demandes_en_attente'],
                    'icon' => 'file',
                    'tone' => 'pink',
                    'hint' => 'Demandes étudiantes',
                    'calcul' => $maintenant,
                ],
                [
                    'label' => 'Signalements en cours',
                    'value' => $counts['signalements_en_cours'],
                    'icon' => 'alert',
                    'tone' => 'amber',
                    'hint' => 'À traiter',
                    'calcul' => $maintenant,
                ],
                [
                    'label' => 'Comptes en attente',
                    'value' => $counts['comptes_en_attente'],
                    'icon' => 'inbox',
                    'tone' => 'pink',
                    'hint' => 'À valider',
                    'calcul' => $maintenant,
                ],
            ];
        }

        $this->app->render('dashboard/' . $role, $data);
    }

    private function dashboardUrl(string $role): string
    {
        return BASE_URL . (self::DASHBOARDS[$role] ?? '/connexion');
    }

    private function renderLogin(?string $error, string $email, ?string $notice = null): void
    {
        $this->app->render('auth/login', [
            'error' => $error,
            'notice' => $notice,
            'email' => $email,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function emailTokenTtl(): int
    {
        return defined('EMAIL_TOKEN_TTL_MINUTES')
            ? max(5, (int) EMAIL_TOKEN_TTL_MINUTES)
            : 1440;
    }

    private function renderRegister(?string $error, array $old): void
    {
        $this->app->render('auth/register', [
            'error' => $error,
            'old' => $old,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
