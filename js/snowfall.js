/* Grabuild: natural, layered snowfall. No external assets. */
(function () {
  'use strict';
  var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  function start() {
    if (motion.matches || document.getElementById('grabuild-snowfall')) return;
    var canvas = document.createElement('canvas');
    canvas.id = 'grabuild-snowfall';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9990;';
    document.body.appendChild(canvas);
    var ctx = canvas.getContext('2d');
    if (!ctx) { canvas.remove(); return; }
    var w, h, flakes = [], last = 0, frame = 0, elapsed = 0;
    // Pre-render soft, irregular snow crystals at three depths.
    var sprites = [0, 1, 2].map(function (layer) {
      var c = document.createElement('canvas'); c.width = c.height = 48;
      var g = c.getContext('2d'), mid = 24;
      var glow = g.createRadialGradient(mid, mid, 1, mid, mid, 23);
      glow.addColorStop(0, 'rgba(255,255,255,1)');
      glow.addColorStop(layer === 2 ? .38 : .52, 'rgba(255,255,255,.88)');
      glow.addColorStop(.75, 'rgba(244,249,255,.38)');
      glow.addColorStop(1, 'rgba(220,235,250,0)');
      g.fillStyle = glow; g.fillRect(0, 0, 48, 48);
      return c;
    });
    function makeFlake(initial) {
      var n = Math.random(), layer = n < .55 ? 0 : n < .88 ? 1 : 2;
      var size = layer === 0 ? 2 + Math.random()*3 : layer === 1 ? 5 + Math.random()*5 : 10 + Math.random()*8;
      return {x:Math.random()*w, y:initial ? Math.random()*h : -size,
        layer:layer, size:size, speed:(layer === 0 ? 13 : layer === 1 ? 27 : 48)*(0.7+Math.random()*.6),
        alpha:(layer === 0 ? .48 : layer === 1 ? .7 : .8)*(0.75+Math.random()*.25),
        phase:Math.random()*6.283, sway:5+Math.random()*13};
    }
    function resize() {
      w = window.innerWidth; h = window.innerHeight;
      var dpr = Math.min(window.devicePixelRatio || 1, 2);
      canvas.width = Math.round(w*dpr); canvas.height = Math.round(h*dpr);
      ctx.setTransform(dpr,0,0,dpr,0,0);
      var count = Math.min(180, Math.max(35, Math.round(w*h/8500)));
      flakes = Array.from({length:count}, function () { return makeFlake(true); });
    }
    function draw(t) {
      var dt = last ? Math.min((t-last)/1000, .05) : 0; last = t; elapsed += dt;
      ctx.clearRect(0,0,w,h);
      // Slowly changing wind, with gentle gusts and independent drifting.
      var wind = 9 + 12*Math.sin(elapsed*.22) + 5*Math.sin(elapsed*.57);
      flakes.forEach(function (f, i) {
        f.y += f.speed*dt;
        f.x += (wind*(.65+f.layer*.35) + Math.sin(elapsed*.8+f.phase)*f.sway)*dt;
        if (f.y > h+f.size) { flakes[i] = makeFlake(false); return; }
        if (f.x > w+f.size) f.x = -f.size;
        if (f.x < -f.size) f.x = w+f.size;
        ctx.globalAlpha = f.alpha;
        ctx.drawImage(sprites[f.layer], f.x-f.size/2, f.y-f.size/2, f.size, f.size);
      });
      ctx.globalAlpha = 1;
      frame = requestAnimationFrame(draw);
    }
    function visibility() {
      cancelAnimationFrame(frame); last = 0;
      if (!document.hidden && !motion.matches) frame = requestAnimationFrame(draw);
    }
    resize(); window.addEventListener('resize', resize, {passive:true});
    document.addEventListener('visibilitychange', visibility);
    if (motion.addEventListener) motion.addEventListener('change', visibility);
    visibility();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
