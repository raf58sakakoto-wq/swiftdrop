// SwiftDrop — Layout JS (sidebar + notifs)

function openSidebar() {
  document.getElementById('sd-sidebar').classList.add('open');
  document.getElementById('sdl-overlay').classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeSidebar() {
  document.getElementById('sd-sidebar').classList.remove('open');
  document.getElementById('sdl-overlay').classList.remove('open');
  document.body.style.overflow = '';
}

// Fermer sidebar si on clique en dehors (touches clavier aussi)
document.addEventListener('keydown', e => {
  if(e.key === 'Escape') closeSidebar();
});

// Compteur notifications via fetch
async function loadNotifCount() {
  try {
    const res  = await fetch('?action=notif_count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const data = await res.json();
    const count = data.count ?? 0;

    const badge = document.getElementById('notif-count');
    const dot   = document.getElementById('topbar-notif-dot');

    if(count > 0){
      if(badge){ badge.textContent = count > 99 ? '99+' : count; badge.style.display = 'inline'; }
      if(dot)  { dot.style.display = 'block'; }
    } else {
      if(badge) badge.style.display = 'none';
      if(dot)   dot.style.display = 'none';
    }
  } catch(e) { /* silencieux */ }
}

document.addEventListener('DOMContentLoaded', () => {
  loadNotifCount();
  // Rafraîchir toutes les 60s
  setInterval(loadNotifCount, 60000);
});
