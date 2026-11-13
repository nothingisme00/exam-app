<script setup>
import { useForm } from '@inertiajs/vue3'
import { KATA_SANDI } from '../batasAkun.js'
import Isian from './Isian.vue'

// Kata sandi operator sendiri. Akun operator lain diurus superadmin, PRD
// bagian 3, jadi sejak 12 November 2026 tidak ada lagi di menu Guru.
defineProps({
    akun: { type: Object, required: true },
})

const sandi = useForm({ kata_sandi_lama: '', kata_sandi: '' })

function simpan() {
    sandi.put('/operator/akun/kata-sandi', { preserveScroll: true, onSuccess: () => sandi.reset() })
}
</script>

<template>
    <section>
        <h2 class="text-lg font-bold">Akun saya</h2>

        <form class="kartu mt-4 space-y-4" @submit.prevent="simpan">
            <dl class="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3">
                <div>
                    <dt class="text-sm text-slate-600">Nama</dt>
                    <dd class="text-base font-medium">{{ akun.nama }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-600">Username</dt>
                    <dd class="font-mono text-base font-medium">{{ akun.username }}</dd>
                </div>
            </dl>

            <div class="grid gap-4 sm:grid-cols-2">
                <Isian
                    v-slot="{ id, salah }"
                    v-model="sandi.kata_sandi_lama"
                    label="Kata sandi sekarang"
                    :kesalahan="sandi.errors.kata_sandi_lama"
                >
                    <input
                        :id="id"
                        v-model="sandi.kata_sandi_lama"
                        type="password"
                        :maxlength="KATA_SANDI.max"
                        autocomplete="current-password"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>

                <Isian
                    v-slot="{ id, salah }"
                    v-model="sandi.kata_sandi"
                    label="Kata sandi baru"
                    :kesalahan="sandi.errors.kata_sandi"
                >
                    <input
                        :id="id"
                        v-model="sandi.kata_sandi"
                        type="password"
                        :maxlength="KATA_SANDI.max"
                        autocomplete="new-password"
                        :placeholder="KATA_SANDI.petunjuk"
                        class="isian mt-2"
                        :class="{ 'isian-salah': salah }"
                    >
                </Isian>
            </div>

            <button type="submit" class="tombol tombol-sekunder" :disabled="sandi.processing">
                Ganti kata sandi
            </button>
        </form>
    </section>
</template>
