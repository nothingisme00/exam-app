import qrcode from 'qrcode-generator'

// QR alamat masuk di kartu ujian. Isinya sama untuk semua kartu, jadi dibuat
// sekali lalu ditempel ke tiap kartu. Digambar di browser seperti QR kode dari
// HP superadmin, karena Composer tidak ada di laptop pemilik produk.
const qr = qrcode(0, 'M')
qr.addData(document.body.dataset.alamatMasuk)
qr.make()

const gambar = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true })

document.querySelectorAll('.qr').forEach((kotak) => {
    kotak.innerHTML = gambar
})
