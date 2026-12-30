<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="t('Reports')" />
    <div class="grid gap-4 sm:grid-cols-2">
      <router-link
        :to="{ name: 'SisReportHeadcount' }"
        class="block rounded-lg border border-gray-25 bg-white p-5 hover:border-primary"
      >
        <h3 class="mb-1 text-lg font-semibold text-gray-90">{{ t("Pupil headcount") }}</h3>
        <p class="mb-0 text-caption text-gray-90">
          {{ t("Pupils enrolled on a reference date, grouped by class, level and implantation.") }}
        </p>
      </router-link>
      <router-link
        :to="{ name: 'SisReportAttendance' }"
        class="block rounded-lg border border-gray-25 bg-white p-5 hover:border-primary"
      >
        <h3 class="mb-1 text-lg font-semibold text-gray-90">{{ t("Attendance summary") }}</h3>
        <p class="mb-0 text-caption text-gray-90">
          {{ t("Present, absent and justified totals from course attendance, per student and class.") }}
        </p>
      </router-link>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"

const { t } = useI18n()
</script>
