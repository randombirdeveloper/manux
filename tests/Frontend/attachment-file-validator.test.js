import { beforeEach, describe, expect, it, vi } from 'vitest';
import { showAlert } from '../../themes/default/assets/js/attachment-uploader/AttachmentFileValidator.js';

describe('AttachmentFileValidator alerts', () => {
  beforeEach(() => {
    document.head.innerHTML = `
      <meta data-swal-config
            data-swal-ok="Tamam"
            data-swal-close="Kapat"
            data-swal-error="Hata"
            data-swal-warning="Uyarı">
    `;
    window.Swal = { fire: vi.fn().mockResolvedValue({ isConfirmed: true }) };
  });

  it('renders oversized attachment errors with every supported close path', async () => {
    await showAlert('error', '', 'Dosya 5 MB sınırını aşıyor.');

    expect(window.Swal.fire).toHaveBeenCalledWith(expect.objectContaining({
      icon: 'error',
      title: 'Hata',
      confirmButtonText: 'Tamam',
      showCloseButton: true,
      allowOutsideClick: true,
      allowEscapeKey: true,
      returnFocus: false,
    }));
  });
});
