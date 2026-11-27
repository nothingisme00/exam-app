// Menyalin teks ke papan klip. Browser menolak clipboard di alamat http biasa
// di jaringan sekolah, jadi cadangannya cara lama lewat textarea sementara.
// Mengembalikan false kalau keduanya ditolak.
export async function salinTeks(isi) {
    try {
        await navigator.clipboard.writeText(isi)

        return true
    } catch {
        const tempat = document.createElement('textarea')
        tempat.value = isi
        tempat.setAttribute('readonly', '')
        tempat.style.position = 'fixed'
        tempat.style.opacity = '0'
        document.body.appendChild(tempat)
        tempat.select()
        const berhasil = document.execCommand('copy')
        tempat.remove()

        return berhasil
    }
}
