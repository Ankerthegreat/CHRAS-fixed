// ─────────────────────────────────────────────────────────────
//  CHRAS — Health & Government Three.js Background
//  Elements: DNA helix, ECG line, Medical cross, Pulse rings
// ─────────────────────────────────────────────────────────────
(function initHealthBackground() {
  const canvas = document.getElementById('bgCanvas');
  if (!canvas || !window.THREE) return;

  const THREE  = window.THREE;
  const W = window.innerWidth, H = window.innerHeight;

  const scene    = new THREE.Scene();
  const camera   = new THREE.PerspectiveCamera(55, W/H, 0.1, 600);
  camera.position.set(0, 0, 100);

  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
  renderer.setSize(W, H);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio, 1.5));
  renderer.setClearColor(0x000000, 0);

  // ── 1. DNA DOUBLE HELIX ─────────────────────────────────────
  const DNA_PTS    = 120;
  const DNA_R      = 8;
  const DNA_H      = 80;
  const DNA_TURNS  = 4;

  const s1pts = [], s2pts = [], rungPts = [];

  for (let i = 0; i < DNA_PTS; i++) {
    const t = i / DNA_PTS;
    const a = t * Math.PI * 2 * DNA_TURNS;
    const y = (t - 0.5) * DNA_H;
    s1pts.push(new THREE.Vector3(Math.cos(a) * DNA_R, y, Math.sin(a) * DNA_R));
    s2pts.push(new THREE.Vector3(Math.cos(a + Math.PI) * DNA_R, y, Math.sin(a + Math.PI) * DNA_R));
    if (i % 6 === 0) {
      rungPts.push(
        new THREE.Vector3(Math.cos(a) * DNA_R, y, Math.sin(a) * DNA_R),
        new THREE.Vector3(Math.cos(a + Math.PI) * DNA_R, y, Math.sin(a + Math.PI) * DNA_R)
      );
    }
  }

  const dna = new THREE.Group();

  dna.add(new THREE.Line(
    new THREE.BufferGeometry().setFromPoints(s1pts),
    new THREE.LineBasicMaterial({ color: 0x7b4bb8, transparent: true, opacity: 0.45 })
  ));
  dna.add(new THREE.Line(
    new THREE.BufferGeometry().setFromPoints(s2pts),
    new THREE.LineBasicMaterial({ color: 0xc9962a, transparent: true, opacity: 0.40 })
  ));
  dna.add(new THREE.LineSegments(
    new THREE.BufferGeometry().setFromPoints(rungPts),
    new THREE.LineBasicMaterial({ color: 0xede8f7, transparent: true, opacity: 0.15 })
  ));

  // Node dots
  const nGeo = new THREE.SphereGeometry(0.55, 8, 8);
  for (let i = 0; i < DNA_PTS; i += 12) {
    const m1 = new THREE.Mesh(nGeo, new THREE.MeshBasicMaterial({ color: 0x7b4bb8, transparent: true, opacity: 0.6 }));
    const m2 = new THREE.Mesh(nGeo, new THREE.MeshBasicMaterial({ color: 0xc9962a, transparent: true, opacity: 0.6 }));
    m1.position.copy(s1pts[i]);
    m2.position.copy(s2pts[i]);
    dna.add(m1, m2);
  }

  dna.position.set(-55, 0, -20);
  dna.rotation.z = 0.1;
  scene.add(dna);

  // ── 2. ECG HEARTBEAT ────────────────────────────────────────
  const ECG_N = 300;

  function ecgPoints(offset) {
    const pts = [];
    for (let i = 0; i < ECG_N; i++) {
      const x    = -85 + (i / ECG_N) * 170;
      const frac = ((i + offset) % ECG_N) / ECG_N;
      const seg  = frac % 0.2;
      const pos  = seg * 5;
      let y = 0;
      if      (pos < 0.3)  y = Math.sin(pos * Math.PI) * 0.8;
      else if (pos < 0.45) y = 0;
      else if (pos < 0.5)  y = -(pos - 0.45) * 20;
      else if (pos < 0.55) y = (pos - 0.5) * 60;
      else if (pos < 0.6)  y = 3 - (pos - 0.55) * 100;
      else if (pos < 0.75) y = Math.sin((pos - 0.6) * Math.PI / 0.15) * 1.1;
      else                 y = 0;
      pts.push(new THREE.Vector3(x, y - 36, -10));
    }
    return pts;
  }

  const ecgGeo = new THREE.BufferGeometry().setFromPoints(ecgPoints(0));
  const ecgMat = new THREE.LineBasicMaterial({ color: 0x5b2d8e, transparent: true, opacity: 0.2 });
  scene.add(new THREE.Line(ecgGeo, ecgMat));

  // ── 3. MEDICAL CROSS ────────────────────────────────────────
  const crossGrp = new THREE.Group();
  const cMat = new THREE.MeshBasicMaterial({ color: 0x7b4bb8, transparent: true, opacity: 0.05, side: THREE.DoubleSide });
  const hBar = new THREE.Mesh(new THREE.PlaneGeometry(14, 4), cMat);
  const vBar = new THREE.Mesh(new THREE.PlaneGeometry(4, 14), cMat);
  crossGrp.add(hBar, vBar);

  const outPts = [
    new THREE.Vector3(-7,2,0), new THREE.Vector3(7,2,0),
    new THREE.Vector3(7,-2,0), new THREE.Vector3(-7,-2,0), new THREE.Vector3(-7,2,0),
    new THREE.Vector3(-2,7,0), new THREE.Vector3(2,7,0),
    new THREE.Vector3(2,-7,0), new THREE.Vector3(-2,-7,0), new THREE.Vector3(-2,7,0),
  ];
  crossGrp.add(new THREE.Line(
    new THREE.BufferGeometry().setFromPoints(outPts),
    new THREE.LineBasicMaterial({ color: 0x7b4bb8, transparent: true, opacity: 0.14 })
  ));

  crossGrp.position.set(55, 10, -15);
  scene.add(crossGrp);

  // ── 4. HEALTH NODES + PULSE RINGS ───────────────────────────
  const nodes = [
    {x:20,y:25,z:-5}, {x:-20,y:-15,z:-5},
    {x:40,y:-20,z:-5}, {x:-40,y:20,z:-5}, {x:0,y:35,z:-5},
  ];

  const nMat = new THREE.MeshBasicMaterial({ color: 0x5b2d8e, transparent: true, opacity: 0.3 });
  const nGeo2 = new THREE.SphereGeometry(1, 10, 10);
  nodes.forEach(n => {
    const m = new THREE.Mesh(nGeo2, nMat);
    m.position.set(n.x, n.y, n.z);
    scene.add(m);
  });

  // Connection lines between nodes
  const connPts = [];
  for (let i = 0; i < nodes.length; i++) {
    for (let j = i+1; j < nodes.length; j++) {
      const a = nodes[i], b = nodes[j];
      if (Math.sqrt((a.x-b.x)**2+(a.y-b.y)**2) < 55) {
        connPts.push(new THREE.Vector3(a.x,a.y,a.z), new THREE.Vector3(b.x,b.y,b.z));
      }
    }
  }
  scene.add(new THREE.LineSegments(
    new THREE.BufferGeometry().setFromPoints(connPts),
    new THREE.LineBasicMaterial({ color: 0x9d6fd4, transparent: true, opacity: 0.09 })
  ));

  // Pulse rings
  const pulseRings = [];
  let lastPulse = 0;

  function spawnPulse() {
    const n   = nodes[Math.floor(Math.random() * nodes.length)];
    const geo = new THREE.RingGeometry(0.2, 0.5, 32);
    const mat = new THREE.MeshBasicMaterial({ color: 0x7b4bb8, transparent: true, opacity: 0.45, side: THREE.DoubleSide });
    const mesh = new THREE.Mesh(geo, mat);
    mesh.position.set(n.x, n.y, n.z);
    mesh.rotation.x = Math.PI / 2;
    scene.add(mesh);
    pulseRings.push({ mesh, life: 0 });
  }

  // ── 5. PARTICLE FIELD ────────────────────────────────────────
  const PC   = 55;
  const pPos = new Float32Array(PC * 3);
  const pCol = new Float32Array(PC * 3);
  const purple = new THREE.Color(0x7b4bb8);
  const gold   = new THREE.Color(0xc9962a);

  for (let i = 0; i < PC; i++) {
    const i3 = i * 3;
    pPos[i3]   = (Math.random()-.5)*180;
    pPos[i3+1] = (Math.random()-.5)*100;
    pPos[i3+2] = (Math.random()-.5)*40 - 20;
    const c    = Math.random() < 0.65 ? purple : gold;
    pCol[i3]=c.r; pCol[i3+1]=c.g; pCol[i3+2]=c.b;
  }

  const pGeo = new THREE.BufferGeometry();
  pGeo.setAttribute('position', new THREE.BufferAttribute(pPos, 3));
  pGeo.setAttribute('color',    new THREE.BufferAttribute(pCol, 3));
  const pMat = new THREE.PointsMaterial({ size:1.1, vertexColors:true, transparent:true, opacity:0.22, sizeAttenuation:true });
  const particles = new THREE.Points(pGeo, pMat);
  scene.add(particles);

  // ── ANIMATION LOOP ───────────────────────────────────────────
  let t = 0, ecgOff = 0;

  function animate() {
    requestAnimationFrame(animate);
    t      += 0.006;
    ecgOff  = (ecgOff + 1.2) % ECG_N;

    // DNA rotation
    dna.rotation.y = t * 0.28;

    // ECG update
    const newPts  = ecgPoints(ecgOff);
    const posAttr = ecgGeo.attributes.position;
    newPts.forEach((p, i) => posAttr.setXYZ(i, p.x, p.y, p.z));
    posAttr.needsUpdate = true;
    ecgMat.opacity = 0.12 + Math.pow(Math.max(0, Math.sin(t * 2.5)), 8) * 0.22;

    // Medical cross float
    crossGrp.rotation.y  = Math.sin(t * 0.4) * 0.1;
    crossGrp.position.y  = 10 + Math.sin(t * 0.5) * 3;

    // Pulse rings
    if (t - lastPulse > 1.6) { spawnPulse(); lastPulse = t; }
    for (let i = pulseRings.length - 1; i >= 0; i--) {
      const r = pulseRings[i];
      r.life += 0.018;
      r.mesh.scale.setScalar(1 + r.life * 12);
      r.mesh.material.opacity = Math.max(0, 0.45 - r.life * 0.45);
      if (r.life > 1) { scene.remove(r.mesh); r.mesh.geometry.dispose(); pulseRings.splice(i,1); }
    }

    // Particles drift
    particles.rotation.y = t * 0.007;
    pMat.opacity = 0.16 + Math.sin(t * 0.3) * 0.05;

    // Camera gentle breathe
    camera.position.x = Math.sin(t * 0.07) * 3;
    camera.position.y = Math.cos(t * 0.05) * 2;
    camera.lookAt(0, 0, 0);

    renderer.render(scene, camera);
  }
  animate();

  window.addEventListener('resize', () => {
    const w = window.innerWidth, h = window.innerHeight;
    camera.aspect = w/h;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h);
  });
})();
