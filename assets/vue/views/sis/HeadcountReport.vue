<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="t('Pupil headcount')" />
    <p class="text-caption text-gray-90">
      {{
        t(
          "The default date is 15 January. The report lists pupils enrolled on that date from the stored enrollment and leaving dates. It does not decide official funding eligibility.",
        )
      }}
    </p>
    <div class="flex flex-wrap items-end gap-4">
      <BaseInputText
        id="sis-headcount-asof"
        v-model="asOf"
        :label="t('Reference date')"
        name="asOf"
      />
      <BaseButton
        :label="t('Search')"
        icon="search"
        type="primary"
        @click="load"
      />
      <BaseButton
        :label="t('Export CSV')"
        icon="export"
        type="primary"
        @click="exportCsv"
      />
    </div>
    <BaseMessage
      v-if="error"
      type="danger"
    >
      {{ t("An error occurred") }}
    </BaseMessage>
    <p v-if="report">
      {{ t("Enrolled pupils") }}: {{ report.enrolledCount }} · {{ t("Regular pupil") }}: {{ report.regularCount }} ·
      {{ t("Free pupil") }}: {{ report.freeCount }}
    </p>
    <BaseTable
      v-if="report"
      :values="report.enrolled"
      :is-loading="loading"
    >
      <Column :header="t('Last name')">
        <template #body="{ data }">{{ data.lastname }}</template>
      </Column>
      <Column :header="t('First name')">
        <template #body="{ data }">{{ data.firstname }}</template>
      </Column>
      <Column :header="t('Classes')">
        <template #body="{ data }">{{ (data.classes || []).join(", ") || "-" }}</template>
      </Column>
      <Column :header="t('Pupil status')">
        <template #body="{ data }">{{ data.pupilStatus || "-" }}</template>
      </Column>
      <Column :header="t('Never present')">
        <template #body="{ data }">{{ data.neverPresent ? t("Yes") : t("No") }}</template>
      </Column>
    </BaseTable>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import BaseTable from "../../components/basecomponents/BaseTable.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const asOf = ref("")
const report = ref(null)
const loading = ref(false)
const error = ref(false)

onMounted(load)

async function load() {
  loading.value = true
  error.value = false
  try {
    report.value = await sisPeopleService.headcount(asOf.value ? { asOf: asOf.value } : {})
    asOf.value = report.value.asOf
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const query = asOf.value ? `?asOf=${encodeURIComponent(asOf.value)}` : ""
  window.location.href = `/sis-data/reports/headcount.csv${query}`
}
</script>
