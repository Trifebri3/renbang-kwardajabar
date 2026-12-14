<template>
    <div class="min-h-screen flex flex-col items-center justify-center bg-gradient-to-br from-amber-50 via-white to-slate-100 px-4 py-10">
        <div class="w-full max-w-md">
            <div class="text-center mb-6">
                <img
                    src="/logo.png"
                    alt="Logo Gerakan Pramuka Kwarda Jawa Barat"
                    class="w-16 h-16 object-contain mx-auto mb-3"
                />
                <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 leading-snug">
                    Bidang Perencanaan dan Pengembangan
                </h1>
                <p class="text-sm font-medium text-slate-600 mt-1">
                    Gerakan Pramuka Kwarda Jawa Barat
                </p>
            </div>

            <div class="bg-white rounded-2xl shadow-xl shadow-slate-200/70 border border-slate-100 p-6 sm:p-8">
                <slot />
            </div>

            <p class="text-center text-xs text-slate-400 mt-6">
                &copy; {{ new Date().getFullYear() }} Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
            </p>
        </div>
    </div>
</template>
