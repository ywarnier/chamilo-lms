<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="title" />
    <dl
      v-if="person"
      class="grid gap-2 sm:grid-cols-2"
    >
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Username") }}</dt>
        <dd>{{ person.username }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Email") }}</dt>
        <dd>{{ person.email }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Student number") }}</dt>
        <dd>{{ person.studentNumber || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Staff number") }}</dt>
        <dd>{{ person.staffNumber || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("National register number") }}</dt>
        <dd>{{ person.nationalRegisterNumber || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("CFWB identifier") }}</dt>
        <dd>{{ person.cfwbId || "-" }}</dd>
      </div>
    </dl>
    <BaseButton
      :label="t('Edit')"
      type="secondary"
      @click="goEdit"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from "vue"
import { useRoute, useRouter } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const person = ref(null)
const title = computed(() =>
  person.value ? `${person.value.firstname} ${person.value.lastname}` : t("People management"),
)

onMounted(async () => {
  person.value = await sisPeopleService.getPerson(route.params.id)
})

function goEdit() {
  router.push({ name: "SisPersonEdit", params: { id: route.params.id } })
}
</script>
