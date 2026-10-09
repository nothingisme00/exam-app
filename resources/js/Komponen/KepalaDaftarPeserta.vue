<template>
    <!-- Judul kolom daftar siswa, hanya di layar lebar, berupa tulisan di atas
         kartu siswa pertama. Templat kolomnya kembar dengan BarisPeserta.vue,
         jadi kalau satu diubah ubah yang lain. Bingkai transparan 2 piksel
         menyamai bingkai kartu, supaya kolomnya sejajar dengan isi kartu.
         Daftar pembungkusnya wajib @container, karena baris ini diukur dari
         lebar daftar, sama dengan kartu siswa yang diukur dari lebarnya
         sendiri. -->
    <li
        class="hidden grid-cols-[minmax(0,1fr)_9rem_11rem_18rem] gap-x-4 border-2 border-transparent px-4 pt-1 text-sm font-semibold text-slate-600 @min-[52rem]:grid"
        aria-hidden="true"
    >
        <span>Siswa</span>
        <span>Keadaan</span>
        <span>Jawaban</span>
        <span class="text-right">Tindakan</span>
    </li>
</template>
