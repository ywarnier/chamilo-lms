<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="title" />
    <BaseMessage
      v-if="error"
      type="danger"
    >
      {{ t("An error occurred") }}
    </BaseMessage>
    <div
      v-else
      class="rounded-lg border border-dashed border-gray-25 bg-white p-8 text-center"
    >
      <BaseIcon
        :icon="icon"
        class="ch-tool-icon"
      />
      <h3 class="mt-3 text-xl font-semibold text-gray-90">{{ title }}</h3>
      <p class="mb-0 text-caption text-gray-90">
        {{ t("Placeholder: this section is not implemented yet.") }}
      </p>
    </div>
    <CountryPackDetails
      v-if="countryPack"
      :pack="countryPack"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseIcon from "../../components/basecomponents/BaseIcon.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import CountryPackDetails from "./CountryPackDetails.vue"
import sisService from "../../services/sisService"

const props = defineProps({
  section: { type: String, required: true },
})

const { t } = useI18n()
const countryPack = ref(null)
const sections = ref([])
const error = ref(false)

const current = computed(() => sections.value.find((item) => item.key === props.section) || null)
const title = computed(() => current.value?.title || t("Manage"))
const icon = computed(() => current.value?.icon || "globe")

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
