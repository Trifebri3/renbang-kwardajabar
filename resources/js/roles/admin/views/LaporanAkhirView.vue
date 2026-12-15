<script setup>
import AdminLayout from '../layouts/AdminLayout.vue';
import MonevFinalReportPanel from '@/components/MonevFinalReportPanel.vue';
</script>

<template>
    <AdminLayout>
        <MonevFinalReportPanel api-prefix="/api/admin" />
    </AdminLayout>
</template>
