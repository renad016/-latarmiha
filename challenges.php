<?php
require_once "config/database.php";
require_once "includes/auth.php";
require_login();
$user=$_SESSION["user_id"];
if(isset($_GET["complete"])){
    $cid=(int)$_GET["complete"];
    $s=$pdo->prepare("SELECT points FROM challenges WHERE id=?"); $s->execute([$cid]); $ch=$s->fetch();
    if($ch){
        try {
            $pdo->beginTransaction();
            $s=$pdo->prepare("INSERT INTO user_challenges(user_id,challenge_id) VALUES(?,?)");
            $s->execute([$user,$cid]);
            $s=$pdo->prepare("UPDATE users SET points=points+? WHERE id=?"); $s->execute([$ch["points"],$user]);
            $pdo->commit();
        } catch(Exception $e){ $pdo->rollBack(); }
    }
    header("Location: challenges.php"); exit;
}
$challenges=$pdo->query("SELECT * FROM challenges ORDER BY id")->fetchAll();
$done=$pdo->prepare("SELECT challenge_id FROM user_challenges WHERE user_id=?"); $done->execute([$user]);
$done=array_column($done->fetchAll(),"challenge_id");
$s=$pdo->prepare("SELECT points FROM users WHERE id=?"); $s->execute([$user]); $points=$s->fetch()["points"];
$title="التحديات"; include "includes/header.php";
?>
<div class="section-head"><div><h1>التحديات</h1><p>اجمعي النقاط بخطوات بسيطة.</p></div><div class="points">⭐ <?= $points ?> نقطة</div></div>
<div class="challenge-grid">
<?php foreach($challenges as $c): $isDone=in_array($c["id"],$done); ?>
<div class="challenge-card"><span class="challenge-icon">🏆</span><h2><?= htmlspecialchars($c["title"]) ?></h2><p><?= htmlspecialchars($c["description"]) ?></p><strong>+<?= $c["points"] ?> نقطة</strong>
<?php if($isDone): ?><button class="btn secondary full" disabled>تم الإنجاز ✓</button>
<?php else: ?><a class="btn primary full" href="?complete=<?= $c["id"] ?>">إنجاز التحدي</a><?php endif; ?></div>
<?php endforeach; ?>
</div>
<?php include "includes/footer.php"; ?>