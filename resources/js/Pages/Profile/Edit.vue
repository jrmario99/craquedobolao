<script setup>
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import ProfileStatsCard from './Partials/ProfileStatsCard.vue';
import ProfilePlanCard from './Partials/ProfilePlanCard.vue';
import H2HCard from './Partials/H2HCard.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail:     { type: Boolean },
    status:              { type: String },
    teams:               { type: Array, default: () => [] },
    favoriteTeamId:      { type: Number, default: null },
    stats:               { type: Object, default: () => ({}) },
    plan:                { type: Object, default: () => ({}) },
    hasPushSubscription: { type: Boolean, default: false },
    h2h:                 { type: Array,  default: () => [] },
});
</script>

<template>
    <Head title="Perfil" />

    <AppLayout title="Perfil">

        <div class="w-full px-4 md:px-8 pt-6 pb-8 space-y-4">

            <!-- Linha 1: info + stats/plano -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">

                <!-- Coluna esquerda: avatar + info do perfil -->
                <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        :teams="teams"
                        :favorite-team-id="favoriteTeamId"
                        :has-push-subscription="hasPushSubscription"
                    />
                </div>

                <!-- Coluna direita: stats + plano -->
                <div class="space-y-4">
                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
                        <ProfileStatsCard :stats="stats" />
                    </div>
                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
                        <ProfilePlanCard :plan="plan" />
                    </div>
                </div>

            </div>

            <!-- Linha 2: H2H -->
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
                <H2HCard :h2h="h2h" />
            </div>

            <!-- Linha 3: senha + exclusão -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">

                <div class="bg-gray-800 rounded-xl border border-gray-700 p-5">
                    <UpdatePasswordForm />
                </div>

                <div class="bg-gray-800 rounded-xl border border-red-900/50 p-5">
                    <DeleteUserForm />
                </div>

            </div>

        </div>
    </AppLayout>
</template>
