<?php
define('PA_APP', true);
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../src/auth.php';
require_once __DIR__ . '/../../src/layout.php';
require_once __DIR__ . '/../../src/ia.php';

require_login();
require_role(['eleve']);
$u = user();

$st = db()->prepare('SELECT id_utilisateur FROM eleves WHERE id_utilisateur = ?');
$st->execute([$u['id']]);
$eleve = $st->fetch();
$idEleve = $eleve ? (int)$eleve['id_utilisateur'] : 0;

$historique = $idEleve ? charger_historique_chatbot($idEleve) : [];

// Si c'est la toute première visite (aucun historique), on génère
// directement le message d'accueil du coach pour ne pas laisser un
// écran vide.
if ($idEleve && empty($historique)) {
    $premierMessage = chatbot_repondre($idEleve, $u['prenom'], []);
    enregistrer_message_chatbot($idEleve, 'coach', $premierMessage);
    $historique = charger_historique_chatbot($idEleve);
}

html_start('Coach IA');
?>
<div class="container-xl px-3" style="max-width:800px;">

  <div class="mb-3">
    <h1 class="h3"><i class="bi bi-robot text-or me-2"></i>Ton coach d'étude</h1>
    <p class="text-muted small mb-0">
      Il connaît tes notes par séquence (<a href="<?= BASE_URL ?>/eleve/mes_notes.php">les modifier</a>) et va d'abord te poser quelques questions avant de te conseiller.
    </p>
  </div>

  <div class="card-pa plain p-0" style="overflow:hidden;">
    <div id="chat-zone" style="height:60vh; overflow-y:auto; padding:1.25rem;">
      <?php foreach ($historique as $m): ?>
        <?php if ($m['role'] === 'eleve'): ?>
          <div class="d-flex justify-content-end mb-3">
            <div class="chat-bulle chat-eleve"><?= nl2br(e($m['contenu'])) ?></div>
          </div>
        <?php else: ?>
          <div class="d-flex justify-content-start mb-3">
            <div class="chat-bulle chat-coach"><?= nl2br(e($m['contenu'])) ?></div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <form id="chat-form" class="d-flex gap-2 p-3" style="border-top:1px solid var(--surface-2);">
      <input type="text" id="chat-input" class="form-control" placeholder="Écris ta réponse..." autocomplete="off" required>
      <button type="submit" class="btn btn-violet px-4"><i class="bi bi-send-fill"></i></button>
    </form>
  </div>

</div>

<style>
.chat-bulle {
  max-width: 75%;
  padding: .65rem 1rem;
  border-radius: 14px;
  line-height: 1.5;
  font-size: .95rem;
}
.chat-coach {
  background: var(--surface-2);
  color: var(--texte);
  border-bottom-left-radius: 4px;
}
.chat-eleve {
  background: var(--accent-grad);
  color: #03202b;
  font-weight: 500;
  border-bottom-right-radius: 4px;
}
.chat-bulle.typing { opacity: .6; font-style: italic; }
</style>

<script>
const chatZone  = document.getElementById('chat-zone');
const chatForm  = document.getElementById('chat-form');
const chatInput = document.getElementById('chat-input');

chatZone.scrollTop = chatZone.scrollHeight;

function ajouterBulle(texte, role) {
  const wrap = document.createElement('div');
  wrap.className = 'd-flex mb-3 ' + (role === 'eleve' ? 'justify-content-end' : 'justify-content-start');
  const bulle = document.createElement('div');
  bulle.className = 'chat-bulle ' + (role === 'eleve' ? 'chat-eleve' : 'chat-coach');
  bulle.textContent = texte;
  wrap.appendChild(bulle);
  chatZone.appendChild(wrap);
  chatZone.scrollTop = chatZone.scrollHeight;
  return bulle;
}

chatForm.addEventListener('submit', async (e) => {
  e.preventDefault();
  const message = chatInput.value.trim();
  if (!message) return;

  ajouterBulle(message, 'eleve');
  chatInput.value = '';
  chatInput.disabled = true;

  const bulleAttente = ajouterBulle('...', 'coach');
  bulleAttente.classList.add('typing');

  try {
    const resp = await fetch('<?= BASE_URL ?>/src/Action/chatbot_message.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'message=' + encodeURIComponent(message)
    });
    const data = await resp.json();
    bulleAttente.classList.remove('typing');
    bulleAttente.textContent = data.reponse || "Désolé, une erreur est survenue. Réessaie.";
  } catch (err) {
    bulleAttente.classList.remove('typing');
    bulleAttente.textContent = "Connexion impossible. Vérifie ta connexion et réessaie.";
  }

  chatInput.disabled = false;
  chatInput.focus();
});
</script>

<?php html_end(); ?>
