import * as THREE from '../vendor/three/three.module.js';
import { OrbitControls } from '../vendor/three/OrbitControls.js';
import { boxPositions, validQuantity, MAX_BOXES, COLUMNS, ROWS, BOX_WIDTH, BOX_HEIGHT, BOX_DEPTH } from './stockopname-pallet-layout.js';

const root = document.getElementById('soPallet');
const viewport = document.getElementById('soPalletViewport');
const status = document.getElementById('soPalletStatus');
const quantity = document.getElementById('soPalletQuantity');
const error = document.getElementById('soPalletError');
const rotate = document.getElementById('soPalletRotate');
const reset = document.getElementById('soPalletReset');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function cartonTexture(top = false) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = top ? '#cba476' : '#b98c59';
    ctx.fillRect(0, 0, 256, 256);
    // Deterministic fine corrugation, so cartons remain legible at every angle.
    for (let i = 0; i < 256; i += 4) {
        ctx.fillStyle = i % 8 === 0 ? '#ffffff09' : '#36210d06';
        ctx.fillRect(i, 0, 1, 256);
    }
    ctx.strokeStyle = '#775332'; ctx.lineWidth = 5;
    ctx.strokeRect(2, 2, 252, 252);
    ctx.fillStyle = '#e0bf89'; ctx.fillRect(110, 3, 36, 250);
    ctx.strokeStyle = '#a27b4b'; ctx.lineWidth = 1;
    ctx.strokeRect(110, 3, 36, 250);
    if (top) {
        ctx.beginPath(); ctx.moveTo(128, 3); ctx.lineTo(128, 253); ctx.stroke();
    } else {
        ctx.fillStyle = '#f3ebdb'; ctx.fillRect(18, 145, 72, 73);
        ctx.fillStyle = '#6b614e'; ctx.font = 'bold 14px sans-serif'; ctx.fillText('BOX', 27, 165);
        for (let i = 0; i < 18; i++) ctx.fillRect(27 + i * 3, 178, i % 3 === 0 ? 2 : 1, 24);
        ctx.font = '24px sans-serif'; ctx.fillStyle = '#594730'; ctx.fillText('↑ ↑', 180, 55);
    }
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

function start() {
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.domElement.tabIndex = 0;
    renderer.domElement.setAttribute('aria-label', 'Palet 3D. Geser atau gunakan tombol panah untuk rotasi; scroll untuk zoom.');
    viewport.appendChild(renderer.domElement);
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(40, 1, 0.1, 500);
    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.enablePan = false;
    controls.autoRotateSpeed = 1.1;
    controls.minPolarAngle = 0.02;
    controls.maxPolarAngle = Math.PI - 0.02;
    scene.add(new THREE.HemisphereLight(0xffffff, 0x8b9c92, 2.6));
    const light = new THREE.DirectionalLight(0xfff5e4, 3.1);
    light.position.set(7, 17, 10);
    light.castShadow = true;
    light.shadow.mapSize.set(1024, 1024);
    Object.assign(light.shadow.camera, { left: -6, right: 6, top: 6, bottom: -6, far: 80 });
    light.shadow.normalBias = 0.025;
    scene.add(light);
    const fill = new THREE.DirectionalLight(0xe3f3ff, 1.4);
    fill.position.set(-8, 6, -7); scene.add(fill);

    const pallet = new THREE.Group();
    scene.add(pallet);
    const wood = new THREE.MeshStandardMaterial({ color: 0x94704b, roughness: 0.95 });
    function timber(w, h, d, x, y, z) {
        const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), wood);
        mesh.position.set(x, y, z); mesh.castShadow = mesh.receiveShadow = true;
        pallet.add(mesh);
    }
    for (const x of [-2.13, 0, 2.13]) timber(0.8, 0.12, 3.85, x, 0.06, 0);
    for (const x of [-2.13, 0, 2.13]) for (const z of [-1.42, 0, 1.42]) timber(0.65, 0.18, 0.65, x, 0.21, z);
    for (let z = -1.6; z <= 1.61; z += 0.8) timber(5.5, 0.12, 0.67, 0, 0.36, z);
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(200, 200), new THREE.ShadowMaterial({ opacity: 0.13 }));
    floor.rotation.x = -Math.PI / 2; floor.position.y = -0.01; floor.receiveShadow = true; scene.add(floor);
    const grid = new THREE.GridHelper(18, 18, 0xcbd9d5, 0xdfe8e4);
    grid.position.y = -0.015; scene.add(grid);
    const sideTexture = cartonTexture(); const topTexture = cartonTexture(true);
    const side = new THREE.MeshStandardMaterial({ map: sideTexture, roughness: 0.9 });
    const top = new THREE.MeshStandardMaterial({ map: topTexture, roughness: 0.85 });
    const boxes = new THREE.InstancedMesh(new THREE.BoxGeometry(BOX_WIDTH, BOX_HEIGHT, BOX_DEPTH), [side, side, top, side, side, side], MAX_BOXES);
    boxes.castShadow = boxes.receiveShadow = true;
    boxes.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
    scene.add(boxes);
    let count = 30;
    let radius = 4;
    let ready = false;
    const matrix = new THREE.Matrix4();
    function fit(resetAngle = false) {
        const height = 0.42 + Math.ceil(count / (COLUMNS * ROWS)) * 0.8;
        const target = new THREE.Vector3(0, height / 2, 0);
        radius = Math.sqrt(5.5 ** 2 + 3.9 ** 2 + height ** 2) / 2;
        const vertical = THREE.MathUtils.degToRad(camera.fov / 2);
        const horizontal = Math.atan(Math.tan(vertical) * camera.aspect);
        const distance = radius / Math.sin(Math.min(vertical, horizontal)) * 1.12;
        const direction = resetAngle || !ready ? new THREE.Vector3(8, 6, 10).normalize() : camera.position.clone().sub(controls.target).normalize();
        controls.target.copy(target);
        camera.position.copy(target).addScaledVector(direction, distance);
        controls.minDistance = radius * 0.6;
        controls.maxDistance = distance * 3;
        camera.far = Math.max(500, distance * 5); camera.updateProjectionMatrix();
        controls.update(); ready = true;
    }
    function update() {
        const next = validQuantity(quantity.value);
        error.hidden = next !== null;
        quantity.setAttribute('aria-invalid', String(next === null));
        if (next === null) {
            error.textContent = 'Masukkan jumlah box berupa bilangan bulat 1–500. Preview tetap menampilkan jumlah terakhir yang valid.';
            return;
        }
        count = next;
        boxPositions(count).forEach((p, index) => boxes.setMatrixAt(index, matrix.makeTranslation(p.x, p.y, p.z)));
        boxes.count = count; boxes.instanceMatrix.needsUpdate = true;
        boxes.computeBoundingSphere();
        root.dataset.boxCount = String(count);
        document.getElementById('soPalletTotal').textContent = count.toLocaleString('id-ID');
        document.getElementById('soPalletLayers').textContent = Math.ceil(count / (COLUMNS * ROWS));
        root.querySelectorAll('[data-pallet-quantity]').forEach(button => button.setAttribute('aria-pressed', String(Number(button.dataset.palletQuantity) === count)));
        renderer.domElement.setAttribute('aria-description', `${count} box pada 1 palet, ${Math.ceil(count / 15)} lapisan.`);
        fit();
    }
    quantity.addEventListener('input', update);
    root.querySelectorAll('[data-pallet-quantity]').forEach(button => button.addEventListener('click', () => { quantity.value = button.dataset.palletQuantity; update(); }));
    rotate.addEventListener('click', () => {
        controls.autoRotate = !controls.autoRotate;
        rotate.setAttribute('aria-pressed', String(controls.autoRotate));
    });
    reducedMotion.addEventListener('change', () => {
        if (reducedMotion.matches) { controls.autoRotate = false; rotate.setAttribute('aria-pressed', 'false'); }
    });
    reset.addEventListener('click', () => { controls.autoRotate = false; rotate.setAttribute('aria-pressed', 'false'); fit(true); });
    renderer.domElement.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', '+', '-', '='].includes(event.key)) return;
        event.preventDefault();
        const offset = camera.position.clone().sub(controls.target);
        const spherical = new THREE.Spherical().setFromVector3(offset);
        if (event.key === 'ArrowLeft') spherical.theta -= 0.15;
        if (event.key === 'ArrowRight') spherical.theta += 0.15;
        if (event.key === 'ArrowUp') spherical.phi -= 0.15;
        if (event.key === 'ArrowDown') spherical.phi += 0.15;
        if (event.key === '+' || event.key === '=') spherical.radius *= 0.9;
        if (event.key === '-') spherical.radius *= 1.1;
        spherical.phi = THREE.MathUtils.clamp(spherical.phi, controls.minPolarAngle, controls.maxPolarAngle);
        spherical.radius = THREE.MathUtils.clamp(spherical.radius, controls.minDistance, controls.maxDistance);
        camera.position.copy(controls.target).add(new THREE.Vector3().setFromSpherical(spherical));
        controls.update();
    });
    const observer = new ResizeObserver(() => {
        const { width, height } = viewport.getBoundingClientRect();
        if (!width || !height) return;
        renderer.setSize(width, height);
        camera.aspect = width / height; camera.updateProjectionMatrix(); fit();
    });
    observer.observe(viewport);
    let visible = true;
    const intersection = new IntersectionObserver(entries => { visible = entries[0].isIntersecting; });
    intersection.observe(viewport);
    let lastTime = 0;
    renderer.setAnimationLoop(time => {
        const delta = lastTime ? Math.min((time - lastTime) / 1000, 0.1) : 0;
        lastTime = time;
        if (!visible || document.hidden) return;
        controls.update(delta); renderer.render(scene, camera);
    });
    renderer.domElement.addEventListener('webglcontextlost', event => {
        event.preventDefault(); renderer.setAnimationLoop(null);
        status.textContent = 'Koneksi grafis terputus. Muat ulang halaman untuk memulihkan tampilan 3D.';
        status.hidden = false; rotate.disabled = reset.disabled = true;
    });
    update();
    status.hidden = true;
    rotate.disabled = reset.disabled = false;
    window.addEventListener('pagehide', event => {
        if (event.persisted) return;
        renderer.setAnimationLoop(null); observer.disconnect(); intersection.disconnect(); controls.dispose();
        scene.traverse(object => { if (object.geometry) object.geometry.dispose(); });
        [wood, side, top, floor.material, grid.material].forEach(material => {
            (Array.isArray(material) ? material : [material]).forEach(item => item.dispose());
        });
        sideTexture.dispose(); topTexture.dispose(); boxes.dispose(); renderer.dispose();
    });
}

try { start(); } catch (exception) {
    status.hidden = false;
    status.textContent = 'Tampilan 3D tidak tersedia. Gunakan browser terbaru dengan WebGL 2 dan akselerasi grafis aktif, lalu muat ulang halaman.';
    console.error('Palet 3D:', exception);
}
