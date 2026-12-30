<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="t('Attendance summary')" />
    <p class="text-caption text-gray-90">
      {{ t("Totals come from Chamilo course attendance sheets. Late marks count as present.") }}
    </p>
    <div class="flex flex-wrap items-end gap-4">
      <BaseInputText
        id="sis-attendance-from"
        v-model="from"
        :label="t('From')"
        name="from"
      />
      <BaseInputText
        id="sis-attendance-to"
        v-model="to"
        :label="t('To')"
        name="to"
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
      {{ t("Present") }}: {{ report.totals.present }} · {{ t("Absent") }}: {{ report.totals.absent }} ·
      {{ t("Absent, justified") }}: {{ report.totals.justified }}
    </p>
    <BaseTable
      v-if="report"
      :values="report.students"
      :is-loading="loading"
    >
      <Column :header="t('Last name')">
        <template #body="{ data }">{{ data.lastname }}</template>
      </Column>
      <Column :header="t('First name')">
        <template #body="{ data }">{{ data.firstname }}</template>
      </Column>
      <Column :header="t('Present')">
        <template #body="{ data }">{{ data.present }}</template>
      </Column>
      <Column :header="t('Absent')">
        <template #body="{ data }">{{ data.absent }}</template>
      </Column>
      <Column :header="t('Absent, justified')">
        <template #body="{ data }">{{ data.justified }}</template>
      </Column>
      <Column :header="t('Late')">
        <template #body="{ data }">{{ data.late }}</template>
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
const from = ref("")
const to = ref("")
const report = ref(null)
const loading = ref(false)
const error = ref(false)

onMounted(load)

async function load() {
  loading.value = true
  error.value = false
  try {
    const params = {}
    if (from.value) {
      params.from = from.value
    }
    if (to.value) {
      params.to = to.value
    }
    report.value = await sisPeopleService.attendance(params)
    from.value = report.value.from
    to.value = report.value.to
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}

function exportCsv() {
  const params = new URLSearchParams()
  if (from.value) {
    params.set("from", from.value)
  }
  if (to.value) {
    params.set("to", to.value)
  }
  const query = params.toString()
  window.location.href = `/sis-data/reports/attendance.csv${query ? `?${query}` : ""}`
}
</script>
