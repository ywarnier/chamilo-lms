<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="t('Manage')" />
    <p class="text-body-2 text-gray-90">
      {{ t("Student Information System: school and training-company administration.") }}
    </p>
    <BaseMessage
      v-if="error"
      type="danger"
    >
      {{ t("An error occurred") }}
    </BaseMessage>
    <div
      v-else
      class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
    >
      <router-link
        v-for="section in sections"
        :key="section.key"
        :to="{ name: sectionRoute(section.key) }"
        class="block rounded-lg border border-gray-25 bg-white p-5 hover:border-primary"
      >
        <BaseIcon
          :icon="section.icon"
          class="ch-tool-icon"
        />
        <h3 class="mt-3 mb-1 text-lg font-semibold text-gray-90">{{ section.title }}</h3>
        <p
          v-if="!implemented[section.key]"
          class="mb-0 text-caption text-gray-90"
        >
          {{ t("Placeholder: this section is not implemented yet.") }}
        </p>
      </router-link>
    </div>
    <CountryPackDetails
      v-if="countryPack"
      :pack="countryPack"
    />
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseIcon from "../../components/basecomponents/BaseIcon.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import CountryPackDetails from "./CountryPackDetails.vue"
import sisService from "../../services/sisService"

const { t } = useI18n()
const sections = ref([])
const countryPack = ref(null)
const error = ref(false)

const routeBySection = {
  people: "SisManagePeople",
  salaries: "SisManageSalaries",
  costs: "SisManageCosts",
  planning: "SisManagePlanning",
  reports: "SisManageReports",
}

const implemented = {
  people: true,
  reports: true,
}

function sectionRoute(key) {
  return routeBySection[key] || "SisManage"
}

onMounted(async () => {
  try {
    const data = await sisService.getDashboard()
    sections.value = data.sections || []
    countryPack.value = data.countryPack || null
  } catch {
    error.value = true
  }
})
</script>
