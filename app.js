/* SOLUGED - version statique (GitHub Pages) : session, RBAC, documents et journal en localStorage */
(function () {
  "use strict";

  var KEY_USER = "soluged_user";
  var KEY_DOCS = "soluged_docs";
  var KEY_LOGS = "soluged_logs";

  var RUBRIQUES = ["Économie et Finances", "Politique Monétaire", "Audit et Qualité (DAQSO)", "Statistiques et Études", "Supervision Bancaire"];
  var PAYS = { GABON: "GABON", CAMEROUN: "CAMEROUN", CONGO: "CONGO", GUINEE_EQUATORIALE: "GUINÉE ÉQUATORIALE", REPUBLIQUE_CENTRAFRICAINE: "RÉPUBLIQUE CENTRAFRICAINE", TCHAD: "TCHAD" };

  var DOCS_INITIAUX = [
    { id: 1, titre: "Rapport sur la politique monétaire et réserves de change CEMAC", annee: "2026", rubrique: "Politique Monétaire", pays: "GABON", par: "Économiste Archiviste Libreville", date: "2026-11-17 07:34", fichier: "" },
    { id: 2, titre: "Note de conjoncture économique et financière - Cameroun", annee: "2026", rubrique: "Économie et Finances", pays: "CAMEROUN", par: "Économiste Archiviste Libreville", date: "2026-11-17 07:34", fichier: "" },
    { id: 3, titre: "Audit interne des systèmes de paiement SYGMA / SYSTAC", annee: "2025", rubrique: "Audit et Qualité (DAQSO)", pays: "CONGO", par: "Administrateur DAQSO", date: "2026-11-17 07:34", fichier: "" },
    { id: 4, titre: "Bilan macroéconomique annuel - Guinée Équatoriale", annee: "2025", rubrique: "Statistiques et Études", pays: "GUINEE_EQUATORIALE", par: "Économiste Archiviste Libreville", date: "2026-11-17 07:34", fichier: "" },
    { id: 5, titre: "Synthèse des opérations de refinancement bancaire", annee: "2024", rubrique: "Supervision Bancaire", pays: "TCHAD", par: "Économiste Archiviste Libreville", date: "2026-11-17 07:34", fichier: "" }
  ];
  var LOGS_INITIAUX = [
    { id: 1, user: "Administrateur DAQSO", role: "administrateur", action: "Initialisation de la base de données SOLUGED", entite: "Système", date: "2026-11-17 07:34" },
    { id: 2, user: "Économiste Archiviste Libreville", role: "economiste_archiviste", action: "Indexation initiale du fonds documentaire Tri-Axe", entite: "Document", date: "2026-11-17 07:34" }
  ];

  /* ---------- Stockage sécurisé ---------- */
  function lire(cle, defaut) {
    try {
      var brut = localStorage.getItem(cle);
      if (brut) { return JSON.parse(brut); }
    } catch (e) {}
    return defaut.slice();
  }
  function ecrire(cle, valeur) {
    try { localStorage.setItem(cle, JSON.stringify(valeur)); return true; } catch (e) { return false; }
  }
  function getUser() {
    try { return JSON.parse(sessionStorage.getItem(KEY_USER)); } catch (e) { return null; }
  }
  function getDocs() { return lire(KEY_DOCS, DOCS_INITIAUX); }
  function getLogs() { return lire(KEY_LOGS, LOGS_INITIAUX); }

  /* ---------- Utilitaires ---------- */
  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }
  function maintenant() {
    var d = new Date(), p = function (n) { return (n < 10 ? "0" : "") + n; };
    return d.getFullYear() + "-" + p(d.getMonth() + 1) + "-" + p(d.getDate()) + " " + p(d.getHours()) + ":" + p(d.getMinutes());
  }
  function journaliser(action, entite) {
    var u = getUser();
    var logs = getLogs();
    var nextId = logs.reduce(function (m, l) { return Math.max(m, l.id); }, 0) + 1;
    logs.push({ id: nextId, user: u ? u.nom : "Inconnu", role: u ? u.role : "-", action: action, entite: entite || "Document", date: maintenant() });
    ecrire(KEY_LOGS, logs);
  }

  /* ---------- Droits RBAC ---------- */
  function peutTeleverser(u) { return u.role === "administrateur" || u.role === "economiste_archiviste"; }
  function peutModifier(u) { return peutTeleverser(u); }
  function peutSupprimer(u) { return u.role === "administrateur"; }
  function peutTelecharger(u) { return u.role === "administrateur" || u.role === "economiste_consultant"; }
  function estAdmin(u) { return u.role === "administrateur"; }

  /* ---------- Garde de page ---------- */
  var user = getUser();
  var page = document.body ? document.body.getAttribute("data-page") : null;
  if (!page) { return; } // index.html : pas de garde

  if (!user) {
    window.location.replace("index.html");
    return;
  }
  var rolesAutorises = (document.body.getAttribute("data-roles") || "").split(",").filter(Boolean);
  if (rolesAutorises.length && rolesAutorises.indexOf(user.role) === -1) {
    window.location.replace("dashboard.html");
    return;
  }

  /* ---------- Rendu commun (en-tête, menu) ---------- */
  function initCommun() {
    var nom = document.getElementById("headerUserName");
    var role = document.getElementById("headerUserRole");
    var av = document.getElementById("headerAvatar");
    if (nom) { nom.textContent = user.nom; }
    if (role) { role.textContent = user.role; }
    if (av) { av.textContent = (user.nom || "?").charAt(0).toUpperCase(); }

    var items = document.querySelectorAll("[data-menu-roles]");
    for (var i = 0; i < items.length; i++) {
      var r = items[i].getAttribute("data-menu-roles").split(",");
      if (r.indexOf(user.role) === -1) { items[i].classList.add("hidden"); }
    }

    var out = document.getElementById("logoutLink");
    if (out) {
      out.addEventListener("click", function (e) {
        e.preventDefault();
        journaliser("Déconnexion du système SOLUGED", "Utilisateur");
        try { sessionStorage.removeItem(KEY_USER); } catch (err) {}
        window.location.href = "index.html";
      });
    }
  }

  /* ---------- Tableau de bord ---------- */
  function rendreDashboard() {
    var docs = getDocs(), logs = getLogs();
    var a = document.getElementById("statTotalDocs"); if (a) { a.textContent = docs.length; }
    var b = document.getElementById("statTotalLogs"); if (b) { b.textContent = logs.length; }
    var tbody = document.getElementById("dashboardRecentDocs");
    if (!tbody) { return; }
    var recents = docs.slice().sort(function (x, y) { return y.id - x.id; }).slice(0, 5);
    tbody.innerHTML = recents.length ? recents.map(function (d) {
      return "<tr><td>" + esc(d.titre) + "</td><td>" + esc(d.annee) + "</td><td>" + esc(d.rubrique) + "</td><td>" + esc(PAYS[d.pays] || d.pays) + "</td><td>" + esc(d.par) + "</td></tr>";
    }).join("") : '<tr class="empty-row"><td colspan="5">Aucun document archivé.</td></tr>';
  }

  /* ---------- Recherche ---------- */
  window.renderSearchResults = function () {
    var tbody = document.getElementById("searchResultsBody");
    if (!tbody) { return; }
    var t = (document.getElementById("filterTitre").value || "").toLowerCase();
    var an = document.getElementById("filterAnnee").value;
    var ru = document.getElementById("filterRubrique").value;
    var pa = document.getElementById("filterPays").value;

    var res = getDocs().filter(function (d) {
      return (!t || d.titre.toLowerCase().indexOf(t) !== -1) && (!an || d.annee === an) && (!ru || d.rubrique === ru) && (!pa || d.pays === pa);
    }).sort(function (x, y) { return y.id - x.id; });

    if (!res.length) {
      tbody.innerHTML = '<tr class="empty-row"><td colspan="6">Aucun document ne correspond à votre recherche.</td></tr>';
      return;
    }
    tbody.innerHTML = res.map(function (d) {
      var actions = "";
      if (peutTelecharger(user)) { actions += '<button class="btn btn-success btn-sm" onclick="telechargerDoc(' + d.id + ')">Télécharger</button>'; }
      if (peutModifier(user)) { actions += '<button class="btn btn-warning btn-sm" onclick="modifierDoc(' + d.id + ')">Modifier</button>'; }
      if (peutSupprimer(user)) { actions += '<button class="btn btn-danger btn-sm" onclick="supprimerDoc(' + d.id + ')">Supprimer</button>'; }
      if (!actions) { actions = "—"; }
      return "<tr><td>" + esc(d.titre) + "</td><td>" + esc(d.annee) + "</td><td>" + esc(d.rubrique) + "</td><td>" + esc(PAYS[d.pays] || d.pays) + "</td><td>" + esc(d.date) + '</td><td><div class="actions-cell">' + actions + "</div></td></tr>";
    }).join("");
  };

  window.telechargerDoc = function (id) {
    if (!peutTelecharger(user)) { return; }
    var d = getDocs().filter(function (x) { return x.id === id; })[0];
    if (!d) { return; }
    var lien = document.createElement("a");
    if (d.fichier && d.fichier.indexOf("data:") === 0) {
      lien.href = d.fichier;
      lien.download = d.nomFichier || ("document-" + d.id);
    } else {
      var texte = "Document archivé dans SOLUGED - BEAC DAQSO Libreville\n" +
        "Titre : " + d.titre + "\nAxe Année : " + d.annee + " | Axe Thème : " + d.rubrique + " | Axe Pays : " + (PAYS[d.pays] || d.pays) + "\n\n" +
        "Fichier d'exemple généré pour la démonstration du téléchargement.";
      lien.href = URL.createObjectURL(new Blob([texte], { type: "text/plain;charset=utf-8" }));
      lien.download = "document-" + d.id + ".txt";
    }
    document.body.appendChild(lien);
    lien.click();
    document.body.removeChild(lien);
    journaliser("Téléchargement du document : " + d.titre, "Document");
  };

  window.modifierDoc = function (id) {
    if (!peutModifier(user)) { return; }
    var docs = getDocs();
    var d = docs.filter(function (x) { return x.id === id; })[0];
    if (!d) { return; }
    var nouveau = window.prompt("Nouveau titre du document :", d.titre);
    if (nouveau === null) { return; }
    nouveau = nouveau.trim();
    if (!nouveau) { return; }
    var ancien = d.titre;
    d.titre = nouveau;
    ecrire(KEY_DOCS, docs);
    journaliser("Modification du document : " + ancien + " → " + nouveau, "Document");
    window.renderSearchResults();
  };

  window.supprimerDoc = function (id) {
    if (!peutSupprimer(user)) { return; }
    var docs = getDocs();
    var d = docs.filter(function (x) { return x.id === id; })[0];
    if (!d || !window.confirm("Supprimer définitivement « " + d.titre + " » ?")) { return; }
    ecrire(KEY_DOCS, docs.filter(function (x) { return x.id !== id; }));
    journaliser("Suppression du document : " + d.titre, "Document");
    window.renderSearchResults();
  };

  /* ---------- Téléversement ---------- */
  window.handleUpload = function (event) {
    event.preventDefault();
    if (!peutTeleverser(user)) { return; }
    var titre = document.getElementById("docTitre").value.trim();
    var annee = document.getElementById("docAnnee").value;
    var rubrique = document.getElementById("docRubrique").value;
    var pays = document.getElementById("docPays").value;
    var input = document.getElementById("docFile");
    var fichier = input.files && input.files[0];
    if (!titre || !fichier) { return; }

    function enregistrer(dataUrl) {
      var docs = getDocs();
      var nextId = docs.reduce(function (m, x) { return Math.max(m, x.id); }, 0) + 1;
      docs.push({ id: nextId, titre: titre, annee: annee, rubrique: rubrique, pays: pays, par: user.nom, date: maintenant(), fichier: dataUrl || "", nomFichier: fichier.name });
      var ok = ecrire(KEY_DOCS, docs);
      journaliser("Téléversement du document : " + titre, "Document");
      var alerte = document.getElementById("uploadAlert");
      alerte.textContent = ok ? "Document « " + titre + " » indexé et journalisé avec succès." : "Document indexé, mais le fichier est trop volumineux pour être conservé dans le navigateur.";
      alerte.className = "alert alert-success show";
      document.getElementById("uploadForm").reset();
    }

    if (fichier.size <= 1000000) {
      var lecteur = new FileReader();
      lecteur.onload = function () { enregistrer(lecteur.result); };
      lecteur.onerror = function () { enregistrer(""); };
      lecteur.readAsDataURL(fichier);
    } else {
      enregistrer("");
    }
  };

  /* ---------- Audit ---------- */
  function rendreAudit() {
    var tbody = document.getElementById("auditTableBody");
    if (!tbody) { return; }
    var logs = getLogs().slice().sort(function (x, y) { return y.id - x.id; });
    tbody.innerHTML = logs.map(function (l) {
      return "<tr><td>#" + l.id + "</td><td>" + esc(l.user) + '</td><td><span class="badge badge-blue">' + esc(l.role) + "</span></td><td>" + esc(l.action) + "</td><td>" + esc(l.entite) + "</td><td>" + esc(l.date) + "</td></tr>";
    }).join("");
  }

  /* ---------- Démarrage ---------- */
  document.addEventListener("DOMContentLoaded", function () {
    initCommun();
    try {
      if (sessionStorage.getItem("soluged_login_pending")) {
        sessionStorage.removeItem("soluged_login_pending");
        journaliser("Connexion authentifiée (Matricule : " + (user.matricule || "-") + ")", "Utilisateur");
      }
    } catch (e) {}
    if (page === "dashboard") { rendreDashboard(); }
    if (page === "recherche") { window.renderSearchResults(); }
    if (page === "audit") { rendreAudit(); }
    var alerts = document.querySelectorAll(".auto-dismiss");
    for (var i = 0; i < alerts.length; i++) {
      (function (a) { setTimeout(function () { a.style.display = "none"; }, 6000); })(alerts[i]);
    }
  });
})();
