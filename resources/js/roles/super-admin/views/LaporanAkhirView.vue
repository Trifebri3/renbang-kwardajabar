<script setup>
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import MonevFinalReportPanel from '@/components/MonevFinalReportPanel.vue';
</script>

<template>
    <SuperAdminLayout>
        <MonevFinalReportPanel api-prefix="/api/super-admin" />
    </SuperAdminLayout>
</template>
