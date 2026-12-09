(function(){
  'use strict';
  const shell=document.querySelector('.app-shell');
  const sidebar=document.querySelector('.sidebar');
  const nav=sidebar&&sidebar.querySelector('nav');
  if(!shell||!sidebar||!nav||sidebar.dataset.enhanced==='1')return;
  sidebar.dataset.enhanced='1';
  const paths={
    'dashboard.php':['Overview','M3 10.5 12 3l9 7.5','M5 9.5V21h14V9.5','M9 21v-7h6v7'],
    'blog.php':['Blog Management','M4 4h16v16H4z','M8 8h8','M8 12h8','M8 16h5'],
    'users.php':['Users & Clients','M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2','M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8','M20 8v6','M17 11h6'],
    'audits.php':['Website Audits','M8 3h8l4 4v14H4V3z','M8 12h8','M8 16h6','M16 3v5h5'],
    'messages.php':['Messages & Files','M3 5h18v14H3z','m3 6 9 7 9-7'],
    'security.php':['Security Monitor','M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z','m9 12 2 2 4-4'],
    'acquisition.php':['Client Acquisition','M3 7h18','M6 3v8','M18 3v8','M5 21h14a2 2 0 0 0 2-2V9H3v10a2 2 0 0 0 2 2z'],
    'acquisition-new-lead.php':['Add Business Lead','M12 5v14','M5 12h14'],
    'research.php':['Website Research','M10.5 3a7.5 7.5 0 1 0 0 15 7.5 7.5 0 0 0 0-15z','m16 16 5 5','M3 10.5h15','M10.5 3a13 13 0 0 1 0 15','M10.5 3a13 13 0 0 0 0 15']
  };
  function icon(d){const s=document.createElementNS('http://www.w3.org/2000/svg','svg');s.setAttribute('viewBox','0 0 24 24');s.setAttribute('fill','none');s.setAttribute('stroke','currentColor');s.setAttribute('stroke-width','1.8');s.setAttribute('stroke-linecap','round');s.setAttribute('stroke-linejoin','round');s.setAttribute('aria-hidden','true');d.forEach(p=>{const e=document.createElementNS('http://www.w3.org/2000/svg','path');e.setAttribute('d',p);s.appendChild(e)});return s}
  nav.querySelectorAll('a[href]').forEach(a=>{
    const key=(a.getAttribute('href')||'').split('/').pop();
    const item=paths[key];if(!item)return;
    const label=a.textContent.trim()||item[0];
    a.textContent='';
    const i=icon(item.slice(1));i.classList.add('nav-icon');a.append(i);
    const span=document.createElement('span');span.className='nav-label';span.textContent=label;a.append(span);
    a.setAttribute('aria-label',label);a.setAttribute('title',label);
  });
  const logout=sidebar.querySelector('form button');
  if(logout){const label=logout.textContent.trim();logout.textContent='';const i=icon(['M10 17l5-5-5-5','M15 12H3','M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7']);i.classList.add('nav-icon');logout.append(i,document.createTextNode(label));}
  const button=document.createElement('button');button.type='button';button.className='sidebar-toggle';
  button.setAttribute('aria-controls','control-navigation');button.setAttribute('aria-expanded','true');
  button.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span class="toggle-label">Collapse menu</span>';
  nav.id='control-navigation';const brand=sidebar.querySelector('.brand');if(brand)brand.insertAdjacentElement('afterend',button);else sidebar.insertBefore(button,nav);
  const storageKey='grabuild-control-sidebar-collapsed';
  let collapsed=false;try{collapsed=localStorage.getItem(storageKey)==='1'}catch(e){}
  function apply(){shell.classList.toggle('sidebar-collapsed',collapsed);button.setAttribute('aria-expanded',String(!collapsed));button.querySelector('.toggle-label').textContent=collapsed?'Expand menu':'Collapse menu';button.title=collapsed?'Expand menu':'Collapse menu';}
  button.addEventListener('click',()=>{collapsed=!collapsed;apply();try{localStorage.setItem(storageKey,collapsed?'1':'0')}catch(e){}});
  apply();
})();