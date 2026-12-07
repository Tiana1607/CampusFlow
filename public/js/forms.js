document.querySelectorAll("form[data-once]").forEach(function (form) {
  form.addEventListener("submit", function () {
    var button = form.querySelector('button[type="submit"]');

    if (button === null || button.disabled) {
      return;
    }

    button.disabled = true;
    button.textContent = button.dataset.loading || "Envoi...";
  });
});
