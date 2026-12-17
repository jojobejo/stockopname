# Three.js 0.187.0

Source: https://www.npmjs.com/package/three/v/0.187.0 (MIT, see LICENSE).
Downloaded from https://cdn.jsdelivr.net/npm/three@0.187.0/ on 2026-12-17.

Files: build/three.module.js, build/three.core.js, examples/jsm/controls/OrbitControls.js, LICENSE.
Only modification: OrbitControls imports `./three.module.js` instead of the bare `three` specifier, so this CodeIgniter app needs neither a bundler nor an import map. All runtime dependencies are served locally.

Update these three JavaScript files together and rerun the pallet browser test when upgrading.
