/* Grabuild public snowfall: lightweight, non-interactive overlay. */
(function () {
  'use strict';
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function start() {
    if (document.getElementById('grabuild-snowfall')) return;
    var canvas = document.createElement('canvas');
    canvas.id = 'grabuild-snowfall';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9990;';
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    if (!ctx) { canvas.remove(); return; }
    var w, h, flakes = [], last = 0, frame = 0;
    function resize() {
      w = window.innerWidth; h = window.innerHeight;
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var count = Math.min(110, Math.max(30, Math.round(w * h / 11000)));
      flakes = Array.from({length: count}, function () {
        return {x: Math.random()*w, y: Math.random()*h, r: 1.1+Math.random()*2.8,
          speed: 16+Math.random()*38, wind: 8+Math.random()*24,
          phase: Math.random()*Math.PI*2, alpha: .55+Math.random()*.4};
      });
    }
    function draw(t) {
      var dt = last ? Math.min((t-last)/1000, .05) : 0;
      last = t;
      ctx.clearRect(0,0,w,h);
      flakes.forEach(function(f) {
        f.y += f.speed*dt;
        f.x += (f.wind+Math.sin(t*.0015+f.phase)*15)*dt;
        if (f.y > h+8) { f.y = -8; f.x = Math.random()*w; }
        if (f.x > w+8) f.x = -8;
        if (f.x < -8) f.x = w+8;
        ctx.beginPath(); ctx.arc(f.x,f.y,f.r,0,Math.PI*2);
        ctx.fillStyle = 'rgba(255,255,255,'+f.alpha+')';
        ctx.strokeStyle = 'rgba(115,155,180,.35)'; ctx.lineWidth = .8;
        ctx.stroke(); ctx.fill();
      });
      frame = requestAnimationFrame(draw);
    }
    function visibility() {
      cancelAnimationFrame(frame); last = 0;
      if (!document.hidden) frame = requestAnimationFrame(draw);
    }
    resize(); window.addEventListener('resize', resize, {passive:true});
    document.addEventListener('visibilitychange', visibility); visibility();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
