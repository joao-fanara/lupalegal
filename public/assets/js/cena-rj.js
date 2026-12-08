/* Lupa Legal: cena do hero, "o Estado do RJ em pontos, sob a lupa". WebGL 1 escrito à mão, sem biblioteca e sem nenhum dado:
   só a forma de public/assets/painel/malha-rj.svg amostrada em pontos. É decorativa (o <figure> é aria-hidden). Sem WebGL, ou se
   a imagem falhar, nada acontece e fica o fallback estático (<img class="cena-fallback">). Com movimento reduzido, um quadro parado.

   Grafos de relações (fictícios; os rótulos são só nomes de tipo, nunca dado). Tipo, forma e cor (paleta da página, sem violeta):
     0 empresa    círculo               --tinta   #ecf4f6   (sempre o nó central)
     1 sócio      círculo               --acento  #56ceb7
     2 vinculada  losango               --medio   #ffc857
     3 órgão      quadrado              azul      #7aa2d8
     4 sanção     triângulo para baixo  --alto    #ff8a7a   (a aresta pisca uma vez em --alto)
     5 contrato   hexágono              --apoio   #abc0c8
     6 licitação  triângulo para cima   azul      #7aa2d8
     7 aditivo    pentágono             --foco    #ffe08a
     8 doação     cruz                  acento claro #9be8d9 (o violeta de --doacao do painel não entra aqui) */
(function () {
  'use strict';
  var figura = document.querySelector('.cena');
  var fallback = figura && figura.querySelector('.cena-fallback');
  if (!figura || !fallback) { return; }

  var parado = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var inicioSetup = performance.now();
  var canvas = document.createElement('canvas');
  canvas.className = 'cena-canvas';
  var gl = null;
  try {
    var opc = { alpha: true, antialias: false, premultipliedAlpha: true };
    gl = canvas.getContext('webgl', opc) || canvas.getContext('experimental-webgl', opc);
  } catch (e) { gl = null; }
  if (!gl) { return; }

  var W = 1020, H = 634, PASSO = 5, RAIO = 70, CICLO_LUPA = 14, CICLO_YAW = 20, ENTRADA = 1.6, T_PARADO = 4;
  var ELEV = 52 * Math.PI / 180, FOV = 32 * Math.PI / 180, YAW = 12 * Math.PI / 180;

  // ---------- shaders (cores: tokens do lupa.css; saída pré-multiplicada, mistura aditiva) ----------
  var VS_PONTOS = 'attribute vec3 a_p;attribute vec2 a_s;uniform mat4 u_m;uniform vec2 u_lc;uniform float u_lr,u_in,u_px,u_ref;varying vec4 v_c;varying vec2 v_g;' +
    'void main(){' +
    'float d=clamp((u_in-a_s.x*.35)/.65,0.,1.);float e=1.-pow(1.-d,3.);float r=1.-e;' +
    'vec2 off=a_p.xy-u_lc;float k=1.-smoothstep(u_lr*.72,u_lr,length(off));' +
    'vec3 p=vec3(u_lc+off*(1.+.25*k),10.*k).xzy;' +
    'p.y=(a_s.y*2.-1.6)*220.*r+10.*k;' +
    'p.xz+=(vec2(a_s.x,fract(a_s.y*7.3))-.5)*160.*r;' +
    'vec4 c=mix(vec4(.671,.753,.784,.35),vec4(.337,.808,.718,.55),a_p.z);c=mix(c,vec4(.337,.808,.718,.85),k);c.a*=e;v_c=c;float g=max(a_p.z*.6,k*.3);v_g=vec2(.55*g,1./(1.+2.*g));' +
    'gl_Position=u_m*vec4(p,1.);' +
    'gl_PointSize=(mix(1.6,2.1,a_p.z)+1.5*k)*(1.+2.*g)*u_px*clamp(u_ref/gl_Position.w,.6,1.5);}';
  var FS_PONTOS = 'precision mediump float;varying vec4 v_c;varying vec2 v_g;' +
    'void main(){float r=length(gl_PointCoord-.5)*2.;float a=((1.-smoothstep(v_g.y*.55,v_g.y,r))+v_g.x*pow(max(1.-r,0.),2.5))*v_c.a;gl_FragColor=vec4(v_c.rgb*a,a);}';
  var VS_ARCO = 'attribute float a_t;uniform mat4 u_m;uniform vec2 u_a,u_b;uniform float u_h,u_head,u_px;varying float v_t,v_b;' +
    'void main(){vec2 q=mix(u_a,u_b,a_t);gl_Position=u_m*vec4(q.x,4.*u_h*a_t*(1.-a_t)+4.,q.y,1.);gl_PointSize=6.*u_px;' +
    'v_t=a_t;v_b=.4+.6*smoothstep(u_head-.55,u_head,a_t);}';
  var VS_ANEL = 'attribute vec2 a_r;uniform mat4 u_m;uniform vec2 u_lc;uniform float u_lr,u_k;varying float v_t,v_b;' +
    'void main(){vec2 d=vec2(cos(a_r.x),sin(a_r.x))*u_lr*u_k*a_r.y;gl_Position=u_m*vec4(u_lc.x+d.x,12.,u_lc.y+d.y,1.);gl_PointSize=1.;v_t=0.;v_b=1.;}';
  var FS_LINHA = 'precision mediump float;varying float v_t,v_b;uniform highp float u_head;uniform float u_pt,u_al;' +
    'void main(){if(v_t>u_head){discard;}float a=u_al*v_b;if(u_pt>.5){a*=smoothstep(1.,.5,length(gl_PointCoord-.5)*2.);}gl_FragColor=vec4(.337,.808,.718,1.)*a;}';

  // Chão técnico: grade sob o mapa, some com a distância; uma faixa de varredura (--acento) atravessa em ~6 s.
  var VS_CHAO = 'attribute vec2 a_g;uniform mat4 u_m;uniform float u_sc;varying float v_b,v_s;' +
    'void main(){gl_Position=u_m*vec4(a_g.x,-5.,a_g.y,1.);float d=length(vec2(a_g.x/980.,a_g.y/640.));' +
    'v_s=exp(-pow((a_g.y-u_sc)/26.,2.));v_b=(1.-smoothstep(.35,1.,d))*(.30+.9*v_s);}';
  var FS_CHAO = 'precision mediump float;varying float v_b,v_s;' +
    'void main(){vec3 c=mix(vec3(.216,.318,.365),vec3(.337,.808,.718),clamp(v_s*1.4,0.,1.));gl_FragColor=vec4(c*v_b,v_b);}';

  // Grafo de relações: nós são sprites com forma por tipo (mapeamento no topo do arquivo), arestas saem do centro. u_s: escala do grafo.
  var VS_NO = 'attribute vec3 a_n;attribute vec3 a_k;uniform mat4 u_m;uniform vec2 u_b;uniform float u_ang,u_rise,u_age,u_px,u_ref,u_s;varying vec3 v_c;varying float v_s;' +
    'void main(){float s=sin(u_ang),c=cos(u_ang);vec3 l=a_n*u_s;vec3 p=vec3(u_b.x+l.x*c-l.z*s,l.y*u_rise+6.,u_b.y+l.x*s+l.z*c);' +
    'float q=clamp((u_age-a_k.y)/.35,0.,1.);float x=q-1.;float pop=1.+2.70158*x*x*x+1.70158*x*x;float k=a_k.x;v_s=k;' +
    'vec3 col=vec3(.337,.808,.718);' +
    'if(k<.5){col=vec3(.925,.957,.965);}else if(k>7.5){col=vec3(.608,.91,.851);}else if(k>6.5){col=vec3(1.,.878,.541);}else if(k>5.5){col=vec3(.478,.635,.847);}' +
    'else if(k>4.5){col=vec3(.671,.753,.784);}else if(k>3.5){col=vec3(1.,.541,.478);}else if(k>2.5){col=vec3(.478,.635,.847);}else if(k>1.5){col=vec3(1.,.784,.341);}' +
    'v_c=col;gl_Position=u_m*vec4(p,1.);gl_PointSize=a_k.z*mix(1.,u_s,.5)*pop/.55*u_px*clamp(u_ref/gl_Position.w,.6,1.6);}';
  var FS_NO = 'precision mediump float;varying vec3 v_c;varying float v_s;uniform float u_al;' +
    'void main(){vec2 c=(gl_PointCoord*2.-1.);float r=length(c);vec2 d=c/.55;float m=length(d);float k=v_s;' +
    'if(k>7.5){m=max(max(abs(d.x),abs(d.y)),min(abs(d.x),abs(d.y))*3.);}' +
    'else if(k>6.5){m=length(d)*cos(mod(atan(d.x,-d.y),1.2566)-.6283)/.809;}' +
    'else if(k>5.5){m=max(d.y/.8,abs(d.x)+(.8-d.y)*.55);}' +
    'else if(k>4.5){m=max(abs(d.x),abs(d.x)*.5+abs(d.y)*.866);}' +
    'else if(k>3.5){m=max(-d.y/.8,abs(d.x)+(d.y+.8)*.55);}' +
    'else if(k>2.5){m=max(abs(d.x),abs(d.y))*1.05;}else if(k>1.5){m=(abs(d.x)+abs(d.y))*.9;}' +
    'float a=((1.-smoothstep(.8,1.,m))+.5*pow(max(1.-r,0.),2.5))*u_al;gl_FragColor=vec4(v_c*a,a);}';
  var VS_ARESTA = 'attribute vec3 a_n;attribute vec3 a_k;uniform mat4 u_m;uniform vec2 u_b;uniform vec3 u_c;uniform float u_ang,u_rise,u_age,u_s;varying float v_f,v_d;' +
    'void main(){float s=sin(u_ang),c=cos(u_ang);float dr=clamp((u_age-a_k.y)/.8,0.,1.);dr=1.-pow(1.-dr,3.);' +
    'vec3 l=mix(u_c,a_n,a_k.x*dr)*u_s;vec3 p=vec3(u_b.x+l.x*c-l.z*s,l.y*u_rise+6.,u_b.y+l.x*s+l.z*c);' +
    'v_f=a_k.z*sin(3.14159*clamp((u_age-1.7)/.6,0.,1.));v_d=step(.0001,dr);gl_Position=u_m*vec4(p,1.);}';
  var FS_ARESTA = 'precision mediump float;varying float v_f,v_d;uniform float u_al;' +
    'void main(){vec3 c=mix(vec3(.337,.808,.718),vec3(1.,.541,.478),v_f);float a=mix(.5,1.,v_f)*u_al*v_d;gl_FragColor=vec4(c*a,a);}';
  // Ligação tracejada entre o nó de um grafo e o de outro (reaproveita o buffer a_t dos arcos); pontas em coordenadas de mundo.
  var VS_LIGA = 'attribute float a_t;uniform mat4 u_m;uniform vec3 u_a,u_b;varying float v_t;void main(){v_t=a_t;gl_Position=u_m*vec4(mix(u_a,u_b,a_t),1.);}';
  var FS_LIGA = 'precision mediump float;varying float v_t;uniform float u_head,u_al;' +
    'void main(){if(v_t>u_head||fract(v_t*18.)>.55){discard;}float a=.4*u_al;gl_FragColor=vec4(.337,.808,.718,1.)*a;}';

  function programa(vs, fs, attrs) {
    function sh(tipo, src) {
      var s = gl.createShader(tipo);
      gl.shaderSource(s, src); gl.compileShader(s);
      return gl.getShaderParameter(s, gl.COMPILE_STATUS) ? s : null;
    }
    var v = sh(gl.VERTEX_SHADER, vs), f = sh(gl.FRAGMENT_SHADER, fs);
    if (!v || !f) { return null; }
    var p = gl.createProgram();
    gl.attachShader(p, v); gl.attachShader(p, f);
    attrs.forEach(function (a, i) { gl.bindAttribLocation(p, i, a); });
    gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) { return null; }
    var u = {};
    for (var i = 0, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS); i < n; i++) {
      var nome = gl.getActiveUniform(p, i).name; u[nome] = gl.getUniformLocation(p, nome);
    }
    return { p: p, u: u };
  }
  var pPontos = programa(VS_PONTOS, FS_PONTOS, ['a_p', 'a_s']);
  var pArco = programa(VS_ARCO, FS_LINHA, ['a_t']);
  var pAnel = programa(VS_ANEL, FS_LINHA, ['a_r']);
  var pChao = programa(VS_CHAO, FS_CHAO, ['a_g']);
  var pNo = programa(VS_NO, FS_NO, ['a_n', 'a_k']);
  var pAresta = programa(VS_ARESTA, FS_ARESTA, ['a_n', 'a_k']);
  var pLiga = programa(VS_LIGA, FS_LIGA, ['a_t']);
  if (!pPontos || !pArco || !pAnel || !pChao || !pNo || !pAresta || !pLiga) { return; }

  function buffer(dados) {
    var b = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, b);
    gl.bufferData(gl.ARRAY_BUFFER, dados, gl.STATIC_DRAW);
    return b;
  }

  // ---------- estado ----------
  var bPontos, bSemente, nPontos = 0, bArco, bAnel, bChao, nChao = 0, N_ARCO = 49, N_ANEL = 96, CICLO_VARREDURA = 6;
  var interiores = [];       // [x, z] dos pontos interiores, para os arcos
  var caminho = null;        // tabela da lupa (x, z), uma volta de CICLO_LUPA s
  var arcos = [], proximoArco = 1.8;
  var tau = parado ? T_PARADO : 0, pausa = 0, proxPausa = 0;   // tau: relógio da lupa, que para 3 s a cada volta
  // Grafos vivos: 4 vagas com buffers próprios (pequenos, preenchidos só no nascimento). Vaga 0 é do grafo da lupa; 1 a 3, dos independentes.
  var vagas = [], grafos = [], ligas = [], proxIndep = 2.5, proxLiga = 4, NOMES = ['empresa', 'sócio', 'vinculada', 'órgão', 'sanção', 'contrato', 'licitação', 'aditivo', 'doação'];
  var rot = document.createElement('canvas'), rctx = rot.getContext('2d'), largTxt = {};
  rot.className = 'cena-canvas cena-rotulos'; rot.setAttribute('aria-hidden', 'true');
  var PAUSA = 3, PAUSA_EM = 5.5, DESCE = 0.6, VIDA = 6, MAX_GRAFOS = 4;
  var t = parado ? T_PARADO : 0, dpr = 1, larg = 0, alt = 0;
  var fonteTxt = 'sans-serif';
  var rodando = false, visivel = true, perdido = false, raf = 0, ultimo = 0, pronta = false;

  // ---------- amostragem da malha ----------
  function amostra(img) {
    var oc = document.createElement('canvas'); oc.width = W; oc.height = H;
    var cx = oc.getContext('2d', { willReadFrequently: true });
    cx.drawImage(img, 0, 0, W, H);
    var d = cx.getImageData(0, 0, W, H).data;
    var colunas = Math.ceil(W / PASSO), linhas = Math.ceil(H / PASSO);
    var dentro = new Uint8Array(colunas * linhas), pts = [];
    for (var j = 0; j < linhas; j++) {
      for (var i = 0; i < colunas; i++) {
        var m = 0, y1 = Math.min(H, (j + 1) * PASSO), x1 = Math.min(W, (i + 1) * PASSO);
        for (var y = j * PASSO; y < y1; y++) {
          for (var x = i * PASSO, k = (y * W + x) * 4 + 3; x < x1; x++, k += 4) { if (d[k] > m) { m = d[k]; } }
        }
        if (m < 38) { continue; }                       // alfa < ~.15: fora do Estado
        var borda = m > 153 ? 1 : 0;                    // alfa > ~.6: divisa
        dentro[j * colunas + i] = 1;
        pts.push((i + .5) * PASSO - W / 2, (j + .5) * PASSO - H / 2, borda);
      }
    }
    return { pts: pts, dentro: dentro, colunas: colunas, linhas: linhas };
  }

  // Lissajous 1:2 sobre o Estado; cada ponto fora do contorno vai para a célula de dentro mais próxima, depois suaviza.
  function montaCaminho(a) {
    var n = 280, xs = [], zs = [];
    function acha(x, z) {
      var ci = Math.floor((x + W / 2) / PASSO), cj = Math.floor((z + H / 2) / PASSO), melhor = null, md = 1e9;
      for (var r = 0; r < 70 && melhor === null; r++) {
        for (var dj = -r; dj <= r; dj++) {
          for (var di = -r; di <= r; di++) {
            if (Math.max(Math.abs(di), Math.abs(dj)) !== r) { continue; }
            var i = ci + di, j = cj + dj;
            if (i < 0 || j < 0 || i >= a.colunas || j >= a.linhas || !a.dentro[j * a.colunas + i]) { continue; }
            var q = di * di + dj * dj;
            if (q < md) { md = q; melhor = [(i + .5) * PASSO - W / 2, (j + .5) * PASSO - H / 2]; }
          }
        }
      }
      return melhor || [0, 0];
    }
    for (var s = 0; s < n; s++) {
      var u = s / n * 2 * Math.PI, p = acha(330 * Math.sin(u), 150 * Math.sin(2 * u + .8));
      xs.push(p[0]); zs.push(p[1]);
    }
    for (var pass = 0; pass < 3; pass++) {
      var nx = [], nz = [];
      for (var i = 0; i < n; i++) {
        var sx = 0, sz = 0;
        for (var o = -3; o <= 3; o++) { sx += xs[(i + o + n) % n]; sz += zs[(i + o + n) % n]; }
        nx.push(sx / 7); nz.push(sz / 7);
      }
      xs = nx; zs = nz;
    }
    return { n: n, x: xs, z: zs };
  }
  function lupaEm(tt) {
    var f = ((tt / CICLO_LUPA) % 1) * caminho.n, i = Math.floor(f), k = f - i, j = (i + 1) % caminho.n;
    return [caminho.x[i] + (caminho.x[j] - caminho.x[i]) * k, caminho.z[i] + (caminho.z[j] - caminho.z[i]) * k];
  }

  // ---------- arcos ----------
  function novoArco(t0) {
    var a, b, tent = 0;
    do {
      a = interiores[Math.floor(Math.random() * interiores.length)]; b = interiores[Math.floor(Math.random() * interiores.length)];
      tent++;
    } while (tent < 30 && Math.hypot(a[0] - b[0], a[1] - b[1]) < 260);
    return { a: a, b: b, h: 30 + 0.22 * Math.hypot(a[0] - b[0], a[1] - b[1]), t0: t0 };
  }

  // ---------- grafos: topologia sorteada a cada vez; nós em anéis inclinados, em alturas diferentes ----------
  var NMAX = 15;
  var PESOS = [[5, 3], [6, 3], [7, 2], [1, 4], [3, 2], [4, 1], [8, 2], [2, 2]];   // [tipo, peso] dos nós que não são o centro
  function sorteiaTipo(sancoes) {
    var tot = 0, i, r;
    for (i = 0; i < PESOS.length; i++) { if (PESOS[i][0] !== 4 || sancoes < 2) { tot += PESOS[i][1]; } }
    r = Math.random() * tot;
    for (i = 0; i < PESOS.length; i++) {
      if (PESOS[i][0] === 4 && sancoes >= 2) { continue; }
      r -= PESOS[i][1];
      if (r <= 0) { return PESOS[i][0]; }
    }
    return 1;
  }
  function novoGrafo(vaga, t0, x, z, esc, nMin, nMax, aMin, aMax) {
    var nn = nMin + Math.floor(Math.random() * (nMax - nMin + 1)), aneis = aMin + Math.floor(Math.random() * (aMax - aMin + 1)), n, sancoes = 0;
    var cfg = [[72, 14, 0.5], [120, 70, -0.6], [165, 105, 0.35]];   // raio, altura (relativa), inclinação (rad)
    var no = new Float32Array(NMAX * 6), ar = new Float32Array(NMAX * 12), cy = 90, nos = [{ x: 0, y: cy, z: 0, tipo: 0, atraso: 0, tam: 34 }];
    no.set([0, cy, 0, 0, 0, 34], 0);                                  // centro: a empresa, maior (tipo 0, sem atraso)
    for (n = 0; n < nn; n++) {
      var tipo = sorteiaTipo(sancoes);
      if (tipo === 4) { sancoes++; }
      var an = cfg[n % aneis], ang = n * 2.4 + Math.random() * 0.5, r = an[0] * (0.85 + Math.random() * 0.3);
      var x1 = r * Math.cos(ang), y1 = cy + (an[1] - 55) + r * Math.sin(ang) * Math.sin(an[2]), z1 = r * Math.sin(ang) * Math.cos(an[2]);
      var atraso = 0.3 + n * 0.07, tam = tipo === 4 ? 16 : (tipo === 3 ? 13 : 14);
      no.set([x1, y1, z1, tipo, atraso, tam], (n + 1) * 6);
      ar.set([0, cy, 0, 0, atraso, tipo === 4 ? 1 : 0, x1, y1, z1, 1, atraso, tipo === 4 ? 1 : 0], n * 12);   // aresta: centro -> nó; a_k = fim, atraso, é sanção
      nos.push({ x: x1, y: y1, z: z1, tipo: tipo, atraso: atraso, tam: tam });
    }
    gl.bindBuffer(gl.ARRAY_BUFFER, vagas[vaga].no); gl.bufferData(gl.ARRAY_BUFFER, no, gl.DYNAMIC_DRAW);
    gl.bindBuffer(gl.ARRAY_BUFFER, vagas[vaga].ar); gl.bufferData(gl.ARRAY_BUFFER, ar, gl.DYNAMIC_DRAW);
    var g = { vaga: vaga, t0: t0, x: x, z: z, esc: esc, n: nn + 1, cy: cy, fim: 0, nos: nos, fase: Math.random() * 6.28 };
    grafos = grafos.filter(function (o) { return o.vaga !== vaga; });
    grafos.push(g);
    return g;
  }
  function sobeGrafo(inicio) {                         // o da lupa: escala 1, 8 a 14 nós em 2 ou 3 anéis; afasta os independentes a menos de 120
    var lp = lupaEm(tau);
    grafos.forEach(function (o) { if (o.vaga && !o.fim && Math.hypot(o.x - lp[0], o.z - lp[1]) < 120) { o.fim = inicio; } });
    novoGrafo(0, inicio, lp[0], lp[1], 1, 8, 14, 2, 3);
  }
  function longe(x, z) { return grafos.every(function (o) { return Math.hypot(o.x - x, o.z - z) >= 120; }); }
  function sobeIndependente(inicio) {                  // escala .65, 5 a 9 nós em 1 ou 2 anéis, ~6 s de vida (sobe .8, segura, desce .6)
    var vaga = 0, i, p = null;
    for (i = 1; i < 4 && !vaga; i++) { if (!grafos.some(function (o) { return o.vaga === i; })) { vaga = i; } }
    if (!vaga) { return false; }
    for (i = 0; i < 25 && !p; i++) {
      var c = interiores[Math.floor(Math.random() * interiores.length)];
      if (longe(c[0], c[1])) { p = c; }
    }
    if (!p) { return false; }
    novoGrafo(vaga, inicio, p[0], p[1], 0.65, 5, 9, 1, 2).fim = inicio + VIDA - DESCE;
    return true;
  }
  // Estado de um grafo no instante t: subida/descida, rotação e opacidade.
  function estado(g) {
    var idade = t - g.t0, sobe = Math.min(idade / 0.8, 1), desce = g.fim ? 1 - Math.min(Math.max((t - g.fim) / DESCE, 0), 1) : 1;
    return { idade: idade, rise: (1 - Math.pow(1 - sobe, 3)) * desce, ang: idade * 0.5 + g.fase, al: desce };
  }
  function mundo(g, e, i) {                            // posição do nó i no mundo (a mesma conta do vertex shader)
    var n = g.nos[i], c = Math.cos(e.ang), s = Math.sin(e.ang), lx = n.x * g.esc, ly = n.y * g.esc, lz = n.z * g.esc;
    return [g.x + lx * c - lz * s, ly * e.rise + 6, g.z + lx * s + lz * c];
  }
  function projeta(m, p) {
    var w = m[3] * p[0] + m[7] * p[1] + m[11] * p[2] + m[15];
    return [((m[0] * p[0] + m[4] * p[1] + m[8] * p[2] + m[12]) / w * 0.5 + 0.5) * larg, (1 - ((m[1] * p[0] + m[5] * p[1] + m[9] * p[2] + m[13]) / w * 0.5 + 0.5)) * alt];
  }

  // ---------- matrizes ----------
  function mul(a, b) {
    var o = new Float32Array(16);
    for (var i = 0; i < 4; i++) { for (var j = 0; j < 4; j++) { var s = 0; for (var k = 0; k < 4; k++) { s += a[k * 4 + j] * b[i * 4 + k]; } o[i * 4 + j] = s; } }
    return o;
  }
  function camera(yaw) {
    var tg = Math.tan(FOV / 2), asp = larg / alt;
    var dist = Math.max(500 / (0.86 * tg * asp), 300 / (0.86 * tg));   // o mapa ocupa ~86% da largura da cena (que sangra até a borda da tela)
    var ex = dist * Math.sin(yaw) * Math.cos(ELEV), ey = dist * Math.sin(ELEV), ez = dist * Math.cos(yaw) * Math.cos(ELEV);
    var l = Math.sqrt(ex * ex + ey * ey + ez * ez), zx = ex / l, zy = ey / l, zz = ez / l;
    var xx = zz, xz = -zx, xl = Math.sqrt(xx * xx + xz * xz); xx /= xl; xz /= xl;     // x = up(0,1,0) × z
    var yx = zy * xz, yy = zz * xx - zx * xz, yz = -zy * xx;                            // y = z × x
    var vista = [xx, yx, zx, 0, 0, yy, zy, 0, xz, yz, zz, 0, -(xx * ex + xz * ez), -(yx * ex + yy * ey + yz * ez), -(zx * ex + zy * ey + zz * ez), 1];
    var f = 1 / tg, n = 10, lo = 6000;
    var proj = [f / asp, 0, 0, 0, 0, f, 0, 0, 0, 0, (lo + n) / (n - lo), -1, 0, 0, 2 * lo * n / (n - lo), 0];
    return { m: mul(proj, vista), dist: dist };
  }

  // ---------- quadro ----------
  function liga(attr, buf, tam) {
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.enableVertexAttribArray(attr);
    gl.vertexAttribPointer(attr, tam, gl.FLOAT, false, 0, 0);
  }
  function ligaI(buf) {   // intercalado: a_n (xyz) e a_k (tipo/fim, atraso, tamanho/flag)
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 24, 0);
    gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 24, 12);
  }
  // Rótulos (nome do tipo) num canvas 2D por cima do WebGL; os dos nós centrais têm prioridade e um rótulo que cruza outro já escrito é pulado.
  function rotulos(cand) {
    rctx.clearRect(0, 0, larg, alt);
    if (!cand.length) { return; }
    var px = Math.round(11.5 * dpr), caixas = [];
    rctx.font = px + 'px ' + fonteTxt; rctx.textBaseline = 'middle'; rctx.lineJoin = 'round'; rctx.lineWidth = 3 * dpr;
    cand.sort(function (a, b) { return (b.c ? 1 : 0) - (a.c ? 1 : 0); });
    cand.forEach(function (c) {
      var w = largTxt[c.txt] || (largTxt[c.txt] = rctx.measureText(c.txt).width);
      var x = c.x + (8 + c.r) * dpr, y = c.y, cx0 = x - 2 * dpr, cy0 = y - px * 0.6, cw = w + 4 * dpr, ch = px * 1.2;
      if (cx0 < 0 || cx0 + cw > larg) { return; }          // não sai da cena
      for (var i = 0; i < caixas.length; i++) {
        var b = caixas[i];
        if (cx0 < b[0] + b[2] && cx0 + cw > b[0] && cy0 < b[1] + b[3] && cy0 + ch > b[1]) { return; }
      }
      caixas.push([cx0, cy0, cw, ch]);
      rctx.strokeStyle = 'rgba(11,23,33,' + (c.a * 0.9).toFixed(2) + ')'; rctx.fillStyle = 'rgba(236,244,246,' + c.a.toFixed(2) + ')';
      rctx.strokeText(c.txt, x, y); rctx.fillText(c.txt, x, y);
    });
  }
  function desenha() {
    gl.clear(gl.COLOR_BUFFER_BIT);
    var cam = camera(YAW * Math.sin(2 * Math.PI * t / CICLO_YAW));
    var lc = lupaEm(tau), cresce = Math.min(Math.max((t - 1.0) / 0.8, 0), 1), raio = Math.max(RAIO * cresce, 1);
    var u = pChao.u;
    gl.useProgram(pChao.p);
    gl.uniformMatrix4fv(u.u_m, false, cam.m); gl.uniform1f(u.u_sc, ((t / CICLO_VARREDURA) % 1) * 1400 - 700);
    liga(0, bChao, 2);
    gl.drawArrays(gl.LINES, 0, nChao);
    u = pPontos.u;
    gl.useProgram(pPontos.p);
    gl.uniformMatrix4fv(u.u_m, false, cam.m);
    gl.uniform2f(u.u_lc, lc[0], lc[1]); gl.uniform1f(u.u_lr, raio);
    gl.uniform1f(u.u_in, Math.min(t / ENTRADA, 1)); gl.uniform1f(u.u_px, dpr); gl.uniform1f(u.u_ref, cam.dist);
    liga(0, bPontos, 3); liga(1, bSemente, 2);
    gl.drawArrays(gl.POINTS, 0, nPontos);
    gl.disableVertexAttribArray(1);

    // anel, 4 marcas de mira (N, S, L, O), cabo e um segundo anel fino que pulsa devagar
    u = pAnel.u;
    gl.useProgram(pAnel.p);
    gl.uniformMatrix4fv(u.u_m, false, cam.m);
    gl.uniform2f(u.u_lc, lc[0], lc[1]); gl.uniform1f(u.u_lr, raio);
    gl.uniform1f(u.u_head, 1); gl.uniform1f(u.u_pt, 0); gl.uniform1f(u.u_al, cresce);
    liga(0, bAnel, 2);
    [1, 1.01, .99, 1.02, .98].forEach(function (k) { gl.uniform1f(u.u_k, k); gl.drawArrays(gl.LINE_LOOP, 0, N_ANEL); });
    gl.uniform1f(u.u_k, 1); gl.drawArrays(gl.LINES, N_ANEL, 10);
    gl.uniform1f(u.u_al, .5 * cresce); gl.uniform1f(u.u_k, 1.3 + .07 * Math.sin(t * 2.2)); gl.drawArrays(gl.LINE_LOOP, 0, N_ANEL);

    // grafos erguidos (o da lupa e os independentes), ligações entre eles e rótulos
    var cand = [];
    var escNo = Math.min(1, Math.max(0.5, larg / dpr / 700));   // nós menores quando a cena é estreita (celular)
    grafos = grafos.filter(function (g) { return estado(g).al > 0; });
    grafos.forEach(function (g) {
      var e = estado(g), v = vagas[g.vaga];
      u = pAresta.u;
      gl.useProgram(pAresta.p);
      gl.uniformMatrix4fv(u.u_m, false, cam.m); gl.uniform2f(u.u_b, g.x, g.z); gl.uniform3f(u.u_c, 0, g.cy, 0); gl.uniform1f(u.u_s, g.esc);
      gl.uniform1f(u.u_ang, e.ang); gl.uniform1f(u.u_rise, e.rise); gl.uniform1f(u.u_age, e.idade); gl.uniform1f(u.u_al, e.al);
      ligaI(v.ar);
      gl.drawArrays(gl.LINES, 0, (g.n - 1) * 2);
      u = pNo.u;
      gl.useProgram(pNo.p);
      gl.uniformMatrix4fv(u.u_m, false, cam.m); gl.uniform2f(u.u_b, g.x, g.z); gl.uniform1f(u.u_s, g.esc);
      gl.uniform1f(u.u_ang, e.ang); gl.uniform1f(u.u_rise, e.rise); gl.uniform1f(u.u_age, e.idade); gl.uniform1f(u.u_al, e.al);
      gl.uniform1f(u.u_px, dpr * escNo); gl.uniform1f(u.u_ref, cam.dist);
      ligaI(v.no);
      gl.drawArrays(gl.POINTS, 0, g.n);
      gl.disableVertexAttribArray(1);
      if (e.al < 0.3) { return; }
      g.nos.forEach(function (n, i) {                  // rótulo: sem nó nascendo (escala < .6) e sem nó apagado (alfa < .3)
        var q = Math.min(Math.max((e.idade - n.atraso) / 0.35, 0), 1), pop = 1 + 2.70158 * Math.pow(q - 1, 3) + 1.70158 * Math.pow(q - 1, 2);
        if (pop < 0.6) { return; }
        var pr = projeta(cam.m, mundo(g, e, i));
        cand.push({ x: pr[0], y: pr[1], txt: NOMES[n.tipo], a: e.al * Math.min(1, (pop - 0.6) / 0.4), r: n.tam * g.esc * 0.35 * escNo, c: i === 0 });
      });
    });
    ligas = ligas.filter(function (l) { return grafos.indexOf(l.a) >= 0 && grafos.indexOf(l.b) >= 0 && t - l.t0 < 4; });
    if (ligas.length) {
      u = pLiga.u;
      gl.useProgram(pLiga.p);
      gl.uniformMatrix4fv(u.u_m, false, cam.m);
      liga(0, bArco, 1);
      ligas.forEach(function (l) {
        var ea = estado(l.a), eb = estado(l.b), pa = mundo(l.a, ea, l.i), pb = mundo(l.b, eb, l.j), idade = t - l.t0;
        gl.uniform3f(u.u_a, pa[0], pa[1], pa[2]); gl.uniform3f(u.u_b, pb[0], pb[1], pb[2]);
        gl.uniform1f(u.u_head, Math.min(idade / 0.7, 1));
        gl.uniform1f(u.u_al, Math.min(ea.al, eb.al, ea.rise, eb.rise) * (idade > 3.3 ? Math.max(0, 1 - (idade - 3.3) / 0.7) : 1));
        gl.drawArrays(gl.LINE_STRIP, 0, N_ARCO);
      });
    }
    rotulos(cand);

    // arcos
    u = pArco.u;
    gl.useProgram(pArco.p);
    gl.uniformMatrix4fv(u.u_m, false, cam.m); gl.uniform1f(u.u_px, dpr);
    liga(0, bArco, 1);
    arcos.forEach(function (a) {
      var idade = t - a.t0, cab = Math.min(idade / 0.9, 1), al = idade < 2.1 ? 1 : Math.max(0, 1 - (idade - 2.1));
      gl.uniform2f(u.u_a, a.a[0], a.a[1]); gl.uniform2f(u.u_b, a.b[0], a.b[1]);
      gl.uniform1f(u.u_h, a.h); gl.uniform1f(u.u_head, cab); gl.uniform1f(u.u_al, al);
      gl.uniform1f(u.u_pt, 0); gl.drawArrays(gl.LINE_STRIP, 0, N_ARCO);
      gl.uniform1f(u.u_pt, 1); gl.drawArrays(gl.POINTS, 0, 1); gl.drawArrays(gl.POINTS, N_ARCO - 1, 1);
    });
  }

  function avanca(dt) {
    t += dt;
    if (pausa > 0) {                                       // lupa parada: o grafo está erguido
      pausa -= dt;
      if (pausa <= 0) { grafos.forEach(function (g) { if (!g.vaga && !g.fim) { g.fim = t; } }); }   // a lupa volta a andar: o grafo dela desce e some em DESCE s
    } else {
      tau += dt;
      if (tau >= proxPausa + PAUSA_EM) { proxPausa += CICLO_LUPA; pausa = PAUSA; sobeGrafo(t); }
    }
    if (t >= proxIndep) { proxIndep = t + 2.2; if (grafos.length < MAX_GRAFOS) { sobeIndependente(t); } }
    if (t >= proxLiga) { proxLiga = t + 4; ligaGrafos(t); }
    arcos = arcos.filter(function (a) { return t - a.t0 < 3.1; });
    if (t >= proximoArco) { proximoArco = t + 2.5; if (arcos.length < 3) { arcos.push(novoArco(t)); } }
  }
  function ligaGrafos(t0) {                            // de vez em quando, uma aresta tracejada liga o nó de um grafo ao de outro (cruzamento entre casos)
    var vivos = grafos.filter(function (g) { return !g.fim && t - g.t0 > 1.5; });
    if (vivos.length < 2 || ligas.length >= 2) { return; }
    var a = vivos[Math.floor(Math.random() * vivos.length)], b = vivos[Math.floor(Math.random() * vivos.length)];
    if (a === b) { return; }
    ligas.push({ a: a, b: b, i: 1 + Math.floor(Math.random() * (a.n - 1)), j: 1 + Math.floor(Math.random() * (b.n - 1)), t0: t0 });
  }
  function laco(ts) {
    raf = 0;
    if (!rodando) { return; }
    avanca(Math.min((ts - ultimo) / 1000, 0.1)); ultimo = ts;
    desenha();
    raf = window.requestAnimationFrame(laco);
  }
  // Roda só com o canvas visível, a aba ativa e movimento permitido.
  function atualiza() {
    var deve = !parado && visivel && !document.hidden && !perdido && pronta;
    if (deve && !rodando) { rodando = true; ultimo = performance.now(); raf = window.requestAnimationFrame(laco); }
    else if (!deve && rodando) { rodando = false; if (raf) { window.cancelAnimationFrame(raf); raf = 0; } }
  }

  function ajusta() {
    var w = figura.clientWidth, h = figura.clientHeight;
    if (!w || !h) { return; }
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    larg = Math.round(w * dpr); alt = Math.round(h * dpr);
    canvas.width = larg; canvas.height = alt; rot.width = larg; rot.height = alt; largTxt = {};
    gl.viewport(0, 0, larg, alt);
    if (pronta && !rodando) { desenha(); }
  }

  function iniciar(img) {
    var a;
    try { a = amostra(img); } catch (e) { return; }      // canvas "sujo" ou sem leitura: fica o fallback
    nPontos = a.pts.length / 3;
    if (nPontos < 500) { return; }
    var sem = new Float32Array(nPontos * 2), pos = new Float32Array(a.pts);
    for (var i = 0; i < nPontos; i++) {
      sem[i * 2] = Math.random(); sem[i * 2 + 1] = Math.random();
      if (pos[i * 3 + 2] === 0) { interiores.push([pos[i * 3], pos[i * 3 + 1]]); }
    }
    caminho = montaCaminho(a);
    bPontos = buffer(pos); bSemente = buffer(sem);
    var tt = new Float32Array(N_ARCO);
    for (i = 0; i < N_ARCO; i++) { tt[i] = i / (N_ARCO - 1); }
    bArco = buffer(tt);
    var an = new Float32Array((N_ANEL + 10) * 2);
    for (i = 0; i < N_ANEL; i++) { an[i * 2] = i / N_ANEL * 2 * Math.PI; an[i * 2 + 1] = 1; }
    an[N_ANEL * 2] = Math.PI / 4; an[N_ANEL * 2 + 1] = 1; an[N_ANEL * 2 + 2] = Math.PI / 4; an[N_ANEL * 2 + 3] = 1.55;
    for (i = 0; i < 4; i++) {   // marcas: do raio .8 ao 1.14, nos quatro pontos cardeais
      var o = (N_ANEL + 2 + i * 2) * 2;
      an[o] = i * Math.PI / 2; an[o + 1] = .8; an[o + 2] = i * Math.PI / 2; an[o + 3] = 1.14;
    }
    bAnel = buffer(an);
    for (i = 0; i < MAX_GRAFOS; i++) { vagas.push({ no: gl.createBuffer(), ar: gl.createBuffer() }); }
    var ch = [];
    for (var gx = -900; gx <= 900; gx += 60) { for (var gz = -660; gz < 660; gz += 60) { ch.push(gx, gz, gx, gz + 60); } }
    for (var gz2 = -660; gz2 <= 660; gz2 += 60) { for (var gx2 = -900; gx2 < 900; gx2 += 60) { ch.push(gx2, gz2, gx2 + 60, gz2); } }
    nChao = ch.length / 2; bChao = buffer(new Float32Array(ch));
    fonteTxt = window.getComputedStyle(figura).fontFamily || 'sans-serif';
    if (parado) {                                       // quadro parado: um arco inteiro, o grafo da lupa e 2 independentes já erguidos, com rótulos
      arcos.push(novoArco(t - 1.6)); sobeGrafo(t - 3);
      sobeIndependente(t - 2.5); sobeIndependente(t - 3);
    }

    gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE);
    gl.clearColor(0, 0, 0, 0);
    figura.appendChild(canvas); figura.appendChild(rot);
    pronta = true;
    ajusta();
    if (!larg) { pronta = false; figura.removeChild(canvas); } // sem tamanho (display:none): o ResizeObserver tenta de novo
    else { prontoPrimeiroQuadro(); }
  }
  function prontoPrimeiroQuadro() {
    desenha();
    figura.classList.add('pronta');                       // só agora o fallback sai
    figura.setAttribute('data-pontos', String(nPontos));
    figura.setAttribute('data-setup-ms', String(Math.round(performance.now() - inicioSetup)));
    atualiza();
  }

  var imagem = new Image();
  imagem.onload = function () { iniciar(imagem); };
  imagem.onerror = function () { /* sem a imagem, fica o fallback */ };
  imagem.src = fallback.getAttribute('src');

  canvas.addEventListener('webglcontextlost', function (ev) {
    ev.preventDefault(); perdido = true; pronta = false; atualiza(); figura.classList.remove('pronta');
  });
  if ('ResizeObserver' in window) { new ResizeObserver(ajusta).observe(figura); } else { window.addEventListener('resize', ajusta); }
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { visivel = es[es.length - 1].isIntersecting; atualiza(); }).observe(figura);
  }
  document.addEventListener('visibilitychange', atualiza);
})();
