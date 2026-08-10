<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/security.php';
session_start_secure();
exiger_connexion();
require_once __DIR__ . '/../../config/database.php';

$offres = get_offres($pdo, (int) $_SESSION['entreprise_id']);
$admin  = est_admin($pdo);
$messages = get_messages($pdo, (int) $_SESSION['entreprise_id'], $admin);

// Suppression d'une offre (POST uniquement, jeton CSRF obligatoire).
if (($_POST['action'] ?? '') === 'supprimer' && verifier_csrf()) {
    $id_offre = (int) ($_POST['id_offre'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM offres WHERE id_offre = :id AND entreprise_id = :eid');
    $stmt->execute([':id' => $id_offre, ':eid' => $_SESSION['entreprise_id']]);
    redirect('dashboard.php');
}

$onglet = ($_GET['onglet'] ?? 'offres') === 'messages' ? 'messages' : 'offres';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — <?= e($_SESSION['entreprise_nom']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/conect.css">
    <link rel="stylesheet" href="../../css/style.css">
    <style>
        .dashboard { max-width: 1100px; margin: 30px auto; padding: 0 20px; width: 100%; }
        .bienvenue { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; }
        .onglets { margin-top: 20px; display: flex; gap: 10px; }
        .onglet { padding: 10px 20px; border-radius: 8px; border: 1px solid #446590; background: transparent;
                  color: #446590; cursor: pointer; text-decoration: none; display: inline-block; }
        .onglet.actif { background: #446590; color: #fff; }
        .liste { margin-top: 25px; display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .carte-offre { border: 2px solid #446590; border-radius: 12px; padding: 18px; background: #f8fafc; }
        .carte-offre h3 { margin: 0 0 8px; color: #446590; }
        .badge { display: inline-block; background: #446590; color: #fff; padding: 3px 12px; border-radius: 99px; font-size: 0.85rem; margin-bottom: 8px; }
        .carte-offre p { margin: 6px 0; color: #333; }
        .date { font-size: 0.8rem; color: #6c757d; }
        .vide { text-align: center; color: #6c757d; margin-top: 40px; }
        .liste-messages { margin-top: 25px; display: flex; flex-direction: column; gap: 15px; }
        .carte-message { border: 1px solid #446590; border-radius: 10px; padding: 15px; background: #f8fafc; text-align: left; }
        .carte-message h3 { margin: 0 0 4px; color: #446590; }
        .carte-message .meta { font-size: 0.8rem; color: #6c757d; }
        @media (max-width: 768px) {
            .liste { grid-template-columns: 1fr; }
            .bienvenue { flex-direction: column; align-items: flex-start; }
        }
        body.active .carte-offre,
        body.active .carte-message { background: #222; }
        body.active .carte-offre p,
        body.active .carte-message p { color: #e8e8e8; }
        body.active .carte-offre h3,
        body.active .carte-message h3 { color: #7fa3c9; }
        body.active .date,
        body.active .carte-message .meta,
        body.active .vide { color: #9aa0a6; }
        body.active .onglet { border-color: #7fa3c9; color: #7fa3c9; }
        body.active .onglet.actif { background: #7fa3c9; color: #0a0a0a; }
        body.active .bienvenue p { color: #9aa0a6 !important; }
    </style>
</head>
<body>
  <script src="../../js/theme.js"></script>
  <header>
    <div class="nom">
        <img src="../img/logo.jpg" alt="Logo CapJob&Help">
        <h1>CapJob<span>&</span>Help</h1>
    </div>
    <div class="dark">
        <p>Mode nuit</p>
        <div class="check_box">
            <input type="checkbox" class="cbox" onclick="dark()">
            <div class="stl"></div>
        </div>
    </div>
</header>

<div class="dashboard">
    <div class="bienvenue">
        <div>
            <h1>Bonjour, <?= e($_SESSION['entreprise_nom']) ?><?php if ($admin): ?> <span class="badge" style="vertical-align:middle;"><i class="fas fa-shield-alt"></i> Admin</span><?php endif; ?></h1>
            <p style="color:#6c757d;">Gérez vos offres d'emploi et vos messages.</p>
        </div>
        <div class="actions">
            <a href="offre/ajouter.php"><button class="btn btn-success"><i class="fas fa-plus"></i> Ajouter une offre</button></a>
            <form method="post" action="../logout.php" style="display:inline; margin:0; padding:0; border:none; margin-top:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger"><i class="fas fa-sign-out-alt"></i> Se déconnecter</button>
            </form>
        </div>
    </div>

    <div class="onglets">
        <a class="onglet <?= $onglet === 'offres' ? 'actif' : '' ?>" href="dashboard.php?onglet=offres">
            <i class="fas fa-briefcase"></i> Mes offres
        </a>
        <a class="onglet <?= $onglet === 'messages' ? 'actif' : '' ?>" href="dashboard.php?onglet=messages">
            <i class="fas fa-envelope"></i> Messages reçus <?php if ($admin): ?><span class="badge">Support</span><?php endif; ?>
        </a>
    </div>

    <?php if ($onglet === 'messages'): ?>
        <?php if (empty($messages)): ?>
            <div class="vide">
                <p>Aucun message reçu pour le moment.</p>
            </div>
        <?php else: ?>
            <div class="liste-messages">
                <?php foreach ($messages as $msg): ?>
                    <div class="carte-message">
                        <h3><?= e($msg['sujet']) ?></h3>
                        <p class="meta">
                            <i class="fas fa-user"></i> <?= e($msg['nom']) ?>
                            &nbsp;|&nbsp;
                            <i class="fas fa-envelope"></i> <?= e($msg['email']) ?>
                            &nbsp;|&nbsp;
                            <i class="fas fa-clock"></i> <?= e(date('d/m/Y à H\hi', strtotime($msg['date_creation']))) ?>
                        </p>
                        <?php if (!empty($msg['offre_poste'])): ?>
                            <p class="meta"><i class="fas fa-briefcase"></i> Au sujet de l'offre : <?= e($msg['offre_poste']) ?></p>
                        <?php endif; ?>
                        <p><?= nl2br(e($msg['message'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if (empty($offres)): ?>
            <div class="vide">
                <p>Aucune offre publiée pour le moment.</p>
                <a href="offre/ajouter.php"><button class="btn btn-primary"><i class="fas fa-briefcase"></i> Publier votre première offre</button></a>
            </div>
        <?php else: ?>
            <div class="liste">
                <?php foreach ($offres as $offre): ?>
                    <div class="carte-offre">
                        <span class="badge"><i class="fas fa-wheelchair"></i> <?= e(libelle_handicap($offre['handicap'])) ?></span>
                        <h3><?= e($offre['poste']) ?></h3>
                        <p><?= nl2br(e($offre['description'])) ?></p>
                        <p class="date"><i class="fas fa-clock"></i> Publiée le <?= e(date('d/m/Y à H\hi', strtotime($offre['date_creation']))) ?></p>
                        <form method="post" action="" onsubmit="return confirm('Supprimer cette offre ?');" style="margin-top:10px; padding:0; border:none;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id_offre" value="<?= (int) $offre['id_offre'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash-alt"></i> Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>
