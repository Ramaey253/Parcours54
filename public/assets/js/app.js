/* ================================================================
   ParcoursAvenir — app.js
   Interactions : quiz, anneaux de score, surbrillance des choix,
   confirmation déconnexion.
   ================================================================ */

document.addEventListener('DOMContentLoaded', function () {
  initQuiz();
  initScoreRings();
  initChoiceCards();
  initLogoutConfirm();
  initPasswordToggle();
});

// ----------------------------------------------------------------
// QUIZ — barre de progression
// ----------------------------------------------------------------
function initQuiz() {
  var bar = document.querySelector('.quiz-progress .progress-bar');
  if (!bar) return;

  var questions = document.querySelectorAll('.quiz-fieldset');
  var total = questions.length;

  function update() {
    var answered = 0;
    questions.forEach(function (q) {
      var checked = q.querySelector('input[type=radio]:checked, input[type=checkbox]:checked');
      var textarea = q.querySelector('textarea');
      if (checked || (textarea && textarea.value.trim() !== '')) answered++;
    });
    var pct = total > 0 ? Math.round(answered / total * 100) : 0;
    bar.style.width = pct + '%';
    bar.setAttribute('aria-valuenow', String(pct));
    bar.textContent = pct + '%';
  }

  var form = document.querySelector('form.quiz-form');
  if (form) form.addEventListener('input', update);
  update();
}

// ----------------------------------------------------------------
// ANNEAU DE SCORE — dégradé conique CSS
// ----------------------------------------------------------------
function initScoreRings() {
  document.querySelectorAll('.score-ring[data-pct]').forEach(function (ring) {
    ring.style.setProperty('--pct', ring.getAttribute('data-pct'));
  });
}

// ----------------------------------------------------------------
// CHOIX DE QUIZ — surbrillance (fallback :has() pour vieux navs)
// ----------------------------------------------------------------
function initChoiceCards() {
  function refreshCards(container) {
    container.querySelectorAll('.choice-card').forEach(function (card) {
      var input = card.querySelector('input');
      if (input) {
        card.classList.toggle('checked', input.checked);
      }
    });
  }

  document.querySelectorAll('form.quiz-form').forEach(function (form) {
    form.addEventListener('change', function () { refreshCards(form); });
    refreshCards(form);
  });
}

// ----------------------------------------------------------------
// AFFICHAGE DU MOT DE PASSE — oeil afficher/masquer (GLOBAL)
// ----------------------------------------------------------------
function initPasswordToggle() {
  document.querySelectorAll('.btn-password-toggle').forEach(function (btn) {
    // Chercher l'input dans .input-group-password
    var container = btn.closest('.input-group-password');
    var input = container ? container.querySelector('input[type="password"],input[type="text"].password-field') : null;
    
    // Fallback pour .input-group (Bootstrap) ou saisie convertie en texte
    if (!input) {
      container = btn.closest('.input-group');
      input = container ? container.querySelector('input[type="password"],input[type="text"],input.password-field') : null;
    }
    if (!input) return;

    btn.addEventListener('click', function (e) {
      e.preventDefault();
      var isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.innerHTML = '<i class="bi bi-eye' + (isHidden ? '-slash' : '') + '"></i>';
      btn.setAttribute('aria-label', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
      btn.setAttribute('title', isHidden ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
  });
}

// ----------------------------------------------------------------
// DÉCONNEXION — confirmation
// ----------------------------------------------------------------
function initLogoutConfirm() {
  var lnk = document.querySelector('a[href*="deconnexion.php"]');
  if (!lnk) return;
  lnk.addEventListener('click', function (e) {
    if (!confirm('Te déconnecter de ParcoursAvenir ?')) e.preventDefault();
  });
}
