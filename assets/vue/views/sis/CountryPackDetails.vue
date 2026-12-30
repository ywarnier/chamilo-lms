<template>
  <div class="rounded-lg border border-gray-25 bg-white p-5">
    <div class="mb-4 flex flex-wrap items-center gap-2">
      <h3 class="mb-0 text-lg font-semibold text-gray-90">{{ t("Country pack details") }}</h3>
      <BaseTag
        type="info"
        :label="t('Active country pack') + ': ' + packLabel"
      />
    </div>
    <dl class="grid gap-2 sm:grid-cols-2">
      <div
        v-for="row in rows"
        :key="row.label"
      >
        <dt class="text-caption font-semibold text-gray-90">{{ row.label }}</dt>
        <dd class="mb-0 text-gray-90">{{ row.value }}</dd>
      </div>
    </dl>
  </div>
</template>

<script setup>
import { computed } from "vue"
import { useI18n } from "vue-i18n"
import BaseTag from "../../components/basecomponents/BaseTag.vue"

const props = defineProps({
  pack: { type: Object, required: true },
})

const { t } = useI18n()

const packLabel = computed(() => props.pack.label || props.pack.code || "")

const rows = computed(() => {
  const staffFields =
    props.pack.staff_fields && "object" === typeof props.pack.staff_fields
      ? Object.values(props.pack.staff_fields).filter((label) => "string" === typeof label)
      : []
  const reports =
    props.pack.reports && "object" === typeof props.pack.reports
      ? Object.values(props.pack.reports).filter((label) => "string" === typeof label)
      : []

  return [
    { label: t("Currency"), value: props.pack.currency || "" },
    { label: t("Date format"), value: props.pack.date_format || "" },
    {
      label: t("Student identifier"),
      value: props.pack.student_id?.label || "",
    },
    { label: t("Staff fields"), value: staffFields.join(", ") },
    { label: t("Reports"), value: reports.length ? reports.join(", ") : t("None") },
  ]
})
</script>
