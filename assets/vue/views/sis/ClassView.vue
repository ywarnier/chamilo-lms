<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="klass?.title || t('Classes')" />
    <p class="text-gray-90">{{ klass?.description }}</p>
    <div class="flex flex-wrap items-end gap-4">
      <BaseInputText
        id="sis-class-member"
        v-model="userId"
        :label="t('User')"
        name="userId"
      />
      <BaseButton
        :label="t('Add')"
        type="success"
        @click="addMember"
      />
    </div>
    <BaseTable :values="klass?.members || []">
      <Column :header="t('Username')">
        <template #body="{ data }">{{ data.username }}</template>
      </Column>
      <Column :header="t('Last name')">
        <template #body="{ data }">{{ data.lastname }}</template>
      </Column>
      <Column :exportable="false">
        <template #body="{ data }">
          <BaseButton
            :label="t('Delete')"
            icon="delete"
            only-icon
            size="small"
            type="danger-text"
            @click="removeMember(data.userId)"
          />
        </template>
      </Column>
    </BaseTable>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue"
import { useRoute } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import BaseTable from "../../components/basecomponents/BaseTable.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const klass = ref(null)
const userId = ref("")

async function load() {
  klass.value = await sisPeopleService.getClass(route.params.id)
}

async function addMember() {
  await sisPeopleService.addClassMember(route.params.id, { userId: Number(userId.value) })
  userId.value = ""
  await load()
}

async function removeMember(id) {
  await sisPeopleService.removeClassMember(route.params.id, id)
  await load()
}

onMounted(load)
</script>
