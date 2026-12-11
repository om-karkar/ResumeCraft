/* rcAlert / rcConfirm: every message in the project uses the same pop-pop animation as login. */
(function () {
  const base = {
    confirmButtonColor: '#1769b5',
    cancelButtonColor: '#8b8799',
    background: 'rgba(255,255,255,.96)',
    showClass: { popup: 'rc-pop-in' },
    hideClass: { popup: 'rc-pop-out' },
    customClass: { popup: 'rc-swal-popup' }
  };
  window.rcAlert = function (title, text, icon, opts) {
    return Swal.fire(Object.assign({}, base, { title: title, text: text || '', icon: icon || 'info', confirmButtonText: 'OK' }, opts || {}));
  };
  window.rcConfirm = function (title, text, confirmText, opts) {
    return Swal.fire(Object.assign({}, base, {
      title: title, text: text || '', icon: 'question', showCancelButton: true, reverseButtons: true,
      confirmButtonText: confirmText || 'Yes', cancelButtonText: 'Cancel'
    }, opts || {})).then(r => r.isConfirmed);
  };
  window.rcToast = function (title, icon) {
    return Swal.fire(Object.assign({}, base, { title: title, icon: icon || 'success', timer: 1400, timerProgressBar: true, showConfirmButton: false }));
  };
})();
