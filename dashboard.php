<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$_SESSION['role'] = 'organizer';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - EventHub Pro</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="hero-bg dot-bg sticky top-0 z-40 shadow-lg">
  <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
    <span class="font-display text-white text-lg font-bold">EventHub <span style="color:#f59e0b">Pro</span></span>
    <a href="index.php" class="nav-link active">Retour accueil</a>
  </div>
</nav>
<main class="max-w-6xl mx-auto px-6 py-10">
  <section id="sec-dashboard">
    <div class="flex items-center justify-between mb-8">
      <div><h2 class="font-display text-2xl font-bold text-slate-900">Dashboard Organisateur</h2><p class="text-slate-500 text-sm mt-1">Mise a jour automatique toutes les 30s</p></div>
      <span id="last-update" class="text-xs text-slate-500 bg-white border border-slate-200 px-4 py-2 rounded-full">En attente...</span>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
      <div class="kpi"><p class="text-xs font-display font-bold text-slate-500 uppercase tracking-widest mb-3">Total inscrits</p><div class="stat-num text-slate-900" id="d-total">0</div></div>
      <div class="kpi"><p class="text-xs font-display font-bold text-slate-500 uppercase tracking-widest mb-3">Nouvelles 24h</p><div class="stat-num text-green-600" id="d-new">0</div></div>
      <div class="kpi"><p class="text-xs font-display font-bold text-slate-500 uppercase tracking-widest mb-3">Taux moyen</p><div class="stat-num text-amber-500" id="d-taux">0%</div></div>
      <div class="kpi"><p class="text-xs font-display font-bold text-slate-500 uppercase tracking-widest mb-3">Alertes 80%</p><div class="stat-num text-red-500" id="d-alert">0</div></div>
    </div>
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm"><h3 class="font-display font-bold text-slate-900 text-base mb-5">Top 3 - Evenements les plus remplis</h3><div id="top-list" class="space-y-4"></div></div>
  </section>
</main>
<div id="toast-container"></div>
<script src="assets/js/app.js"></script>
<script>document.addEventListener('DOMContentLoaded', startDash);</script>
</body>
</html>
