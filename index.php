<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>EventHub Pro - ENSA Marrakech</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<nav class="hero-bg dot-bg sticky top-0 z-40 shadow-lg">
  <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background:#f59e0b;color:white">EH</div>
      <span class="font-display text-white text-lg font-bold">EventHub <span style="color:#f59e0b">Pro</span></span>
    </div>
    <div class="hidden md:flex items-center gap-7">
      <button class="nav-link active" onclick="showSection('events',this)">Evenements</button>
      <button class="nav-link" onclick="showSection('dashboard',this)">Dashboard</button>
      <button class="nav-link" onclick="showSection('create',this)">Creer</button>
    </div>
    <a href="dashboard.php" class="px-4 py-2 rounded-lg text-xs font-display font-bold tracking-widest uppercase" style="background:#f59e0b;color:#0f1f3d">Connexion</a>
  </div>
</nav>

<section class="hero-bg dot-bg py-14 px-6">
  <div class="max-w-6xl mx-auto grid md:grid-cols-2 gap-12 items-center">
    <div>
      <span class="inline-block badge mb-4" style="background:rgba(245,158,11,.2);color:#f59e0b">MVP Examen PHP Avance</span>
      <h1 class="text-4xl md:text-5xl font-display font-extrabold text-white leading-tight mb-4">Gerez vos<br><span style="color:#f59e0b">evenements</span><br>intelligemment</h1>
      <p class="text-slate-300 text-sm leading-relaxed mb-8">Inscriptions, tickets PDF, notifications email et statistiques temps reel.</p>
      <div class="flex flex-wrap gap-3">
        <button onclick="showSection('events',document.querySelectorAll('.nav-link')[0])" class="px-6 py-3 rounded-xl font-display font-bold text-sm text-white" style="background:#2563eb">Voir les evenements</button>
        <button onclick="showSection('create',document.querySelectorAll('.nav-link')[2])" class="px-6 py-3 rounded-xl font-display font-bold text-sm border border-white/20 text-white hover:bg-white/10 transition">Creer un evenement</button>
      </div>
    </div>
    <div class="grid grid-cols-2 gap-4">
      <div class="rounded-2xl p-5" style="background:rgba(255,255,255,.08)"><div class="stat-num text-white" id="h-total">0</div><div class="text-white/50 text-sm mt-1 font-display">Top events</div></div>
      <div class="rounded-2xl p-5" style="background:rgba(255,255,255,.08)"><div class="stat-num text-white" id="h-inscrits">0</div><div class="text-white/50 text-sm mt-1 font-display">Inscrits</div></div>
      <div class="rounded-2xl p-5" style="background:rgba(255,255,255,.08)"><div class="stat-num" style="color:#f59e0b" id="h-complets">0</div><div class="text-white/50 text-sm mt-1 font-display">Alertes 80%</div></div>
      <div class="rounded-2xl p-5" style="background:rgba(255,255,255,.08)"><div class="stat-num text-teal-400" id="h-new24">0</div><div class="text-white/50 text-sm mt-1 font-display">Nouvelles 24h</div></div>
    </div>
  </div>
</section>

<main class="max-w-6xl mx-auto px-6 py-10">
  <section id="sec-events">
    <div class="flex flex-col md:flex-row gap-4 mb-8 items-start md:items-center">
      <input id="search-input" type="text" placeholder="Rechercher un evenement..." class="form-input flex-1" oninput="debounceSearch()">
      <select id="filter-cat" class="form-input w-auto text-sm" onchange="loadEvents()">
        <option value="">Toutes categories</option><option value="tech">Tech</option><option value="design">Design</option><option value="business">Business</option><option value="science">Science</option>
      </select>
      <select id="filter-places" class="form-input w-auto text-sm" onchange="loadEvents()">
        <option value="">Toutes places</option><option value="1">Avec places dispo</option>
      </select>
    </div>
    <div class="flex gap-2 mb-7 bg-white border border-slate-200 p-1 rounded-full w-fit shadow-sm">
      <button class="tab-btn active" onclick="filterTab('all',this)">Tous</button>
      <button class="tab-btn" onclick="filterTab('upcoming',this)">A venir</button>
      <button class="tab-btn" onclick="filterTab('full',this)">Complets</button>
    </div>
    <div id="events-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6"></div>
  </section>

  <section id="sec-dashboard" class="hidden">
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

  <section id="sec-create" class="hidden">
    <div class="max-w-2xl mx-auto">
      <h2 class="font-display text-2xl font-bold text-slate-900 mb-6">Creer un evenement</h2>
      <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-sm space-y-5">
        <input type="text" id="f-title" class="form-input" placeholder="Titre *">
        <textarea id="f-desc" rows="3" class="form-input resize-none" placeholder="Description *"></textarea>
        <div class="grid grid-cols-2 gap-4"><input type="datetime-local" id="f-date" class="form-input"><input type="text" id="f-lieu" class="form-input" placeholder="Lieu *"></div>
        <div class="grid grid-cols-3 gap-4"><input type="number" id="f-cap" min="1" class="form-input" placeholder="Capacite *"><input type="number" id="f-price" min="0" step="0.01" class="form-input" placeholder="Prix"><select id="f-cat" class="form-input"><option value="">Categorie *</option><option value="tech">Tech</option><option value="design">Design</option><option value="business">Business</option><option value="science">Science</option></select></div>
        <input type="email" id="f-email" class="form-input" placeholder="Email organisateur *" value="orga@ensa.ma">
        <button onclick="submitCreate()" class="w-full py-3 rounded-xl font-display font-bold text-sm text-white flex items-center justify-center gap-2" style="background:#2563eb" id="btn-create"><span id="lbl-create">Creer l'evenement</span><span id="spn-create" class="spinner hidden"></span></button>
      </div>
    </div>
  </section>
</main>

<div id="modal-reg" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="p-6 border-b border-slate-100 flex items-start justify-between">
      <div><h3 class="font-display font-bold text-slate-900 text-lg" id="m-title">Inscription</h3><p class="text-slate-500 text-sm mt-1" id="m-info">-</p></div>
      <button onclick="closeReg()" class="text-slate-400 hover:text-slate-700 text-xl font-bold leading-none">x</button>
    </div>
    <div class="p-6 space-y-4">
      <input id="r-name" type="text" class="form-input" placeholder="Nom complet *">
      <input id="r-email" type="email" class="form-input" placeholder="Email *">
      <div class="rounded-xl p-4 bg-slate-50 border border-slate-200"><div class="flex justify-between text-xs font-display font-bold mb-2"><span class="text-slate-500">Places restantes</span><span class="text-slate-900" id="m-places">-</span></div><div class="cap-bar"><div class="cap-bar-fill" id="m-bar" style="width:0%;background:#2563eb"></div></div></div>
      <button onclick="submitReg()" id="btn-reg" class="w-full py-3 rounded-xl font-display font-bold text-sm text-white" style="background:#2563eb"><span id="lbl-reg">S'inscrire & recevoir le ticket PDF</span><span id="spn-reg" class="spinner hidden"></span></button>
    </div>
  </div>
</div>

<div id="toast-container"></div>
<footer class="mt-16 border-t border-slate-200 py-8 px-6 bg-white"><div class="max-w-6xl mx-auto text-xs text-slate-400 font-display">EventHub Pro - PDO - PHPMailer - TCPDF - Fetch API</div></footer>
<script src="assets/js/app.js"></script>
</body>
</html>
