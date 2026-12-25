(function () {
  'use strict';

  var manifest = document.querySelector('link[rel="manifest"]');
  if (!manifest) return;
  var appUrl = new URL('.', manifest.href).toString();
  var pendingPrompt = null;
  var installedHere = false;
  var userAgent = navigator.userAgent || '';
  var isIpadDesktopMode = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;
  var isMobile = Boolean((navigator.userAgentData && navigator.userAgentData.mobile) ||
    /Android|iPhone|iPad|iPod|Mobile|Windows Phone/i.test(userAgent) || isIpadDesktopMode);

  function isInstalledDisplay() {
    return window.matchMedia('(display-mode: fullscreen)').matches ||
      window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  }

  function updateInstallControls() {
    var installed = installedHere || isInstalledDisplay();
    document.querySelectorAll('[data-install-app]').forEach(function (button) {
      button.hidden = installed;
      button.style.display = installed ? 'none' : '';
    });
    document.querySelectorAll('[data-install-label]').forEach(function (label) {
      label.textContent = isMobile ? 'Pasang aplikasi di perangkat' : 'Pasang aplikasi di komputer';
    });
    document.querySelectorAll('[data-device-label]').forEach(function (label) {
      label.textContent = window.isSecureContext
        ? 'Data stok memerlukan koneksi server.'
        : 'Pemasangan memerlukan HTTPS atau localhost.';
      label.style.display = installed ? 'none' : '';
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', updateInstallControls);
  } else {
    updateInstallControls();
  }

  if (window.isSecureContext && 'serviceWorker' in navigator) {
    navigator.serviceWorker.register(new URL('sw.js', appUrl).toString(), {
      scope: appUrl, updateViaCache: 'none'
    }).catch(function (error) {
      console.warn('Service worker Stock Opname gagal didaftarkan:', error);
    });
  }

  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    pendingPrompt = event;
    updateInstallControls();
  });

  window.addEventListener('appinstalled', function () {
    pendingPrompt = null;
    installedHere = true;
    updateInstallControls();
  });

  document.addEventListener('click', async function (event) {
    var button = event.target.closest('[data-install-app]');
    if (!button) return;
    event.preventDefault();
    if (installedHere || isInstalledDisplay()) return;

    if (pendingPrompt) {
      var prompt = pendingPrompt;
      pendingPrompt = null;
      try {
        await prompt.prompt();
        await prompt.userChoice;
      } catch (error) {
        console.warn('Dialog pemasangan tidak tersedia:', error);
      }
      updateInstallControls();
      return;
    }

    if (!window.isSecureContext) {
      alert('Buka ' + appUrl + ' melalui HTTPS dengan sertifikat yang dipercaya perangkat. Akses HTTP melalui IP jaringan tidak mendukung pemasangan PWA.');
      return;
    }

    if (isMobile) {
      alert(/iPhone|iPad|iPod/i.test(userAgent) || isIpadDesktopMode
        ? 'Buka menu Bagikan pada browser, lalu pilih Tambahkan ke Layar Utama. Buka ikon yang dibuat untuk tampilan layar penuh.'
        : 'Buka menu browser (tiga titik), lalu pilih Instal aplikasi atau Tambahkan ke layar utama. Buka ikon yang dibuat untuk tampilan layar penuh.');
      return;
    }

    alert('Buka menu browser komputer, lalu pilih Instal aplikasi atau Buat pintasan jika tersedia.');
  });
}());
