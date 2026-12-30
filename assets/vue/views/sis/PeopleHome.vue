<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="t('People management')" />
    <div class="flex flex-wrap gap-2">
      <BaseButton
        v-for="tab in tabs"
        :key="tab.kind"
        :label="t(tab.label)"
        :type="kind === tab.kind ? 'primary' : 'tertiary-alternative'"
        @click="selectKind(tab.kind)"
      />
    </div>
    <div class="flex flex-wrap items-end gap-4">
      <BaseInputText
        id="sis-people-search"
        v-model="keyword"
        :label="t('Search')"
        name="q"
      />
      <BaseButton
        :label="t('Search')"
        icon="search"
        type="primary"
        @click="load"
      />
      <BaseButton
        :label="t('Create')"
        icon="plus"
        type="success"
        @click="goCreate"
      />
    </div>
    <BaseMessage
      v-if="error"
      type="danger"
    >
      {{ t("An error occurred") }}
    </BaseMessage>
    <BaseTable
      v-else-if="'class' !== kind"
      :values="items"
      :is-loading="loading"
    >
      <Column :header="t('Last name')">
        <template #body="{ data }">{{ data.lastname }}</template>
      </Column>
      <Column :header="t('First name')">
        <template #body="{ data }">{{ data.firstname }}</template>
      </Column>
      <Column :header="t('Username')">
        <template #body="{ data }">{{ data.username }}</template>
      </Column>
      <Column
        v-if="'student' === kind"
        :header="t('Student number')"
      >
        <template #body="{ data }">{{ data.studentNumber || "-" }}</template>
      </Column>
      <Column
        v-if="'staff' === kind"
        :header="t('Staff number')"
      >
        <template #body="{ data }">{{ data.staffNumber || "-" }}</template>
      </Column>
      <Column :exportable="false">
        <template #body="{ data }">
          <div class="text-end space-x-2 rtl:space-x-reverse">
            <BaseButton
              :label="t('View')"
              icon="eye"
              only-icon
              size="small"
              type="primary-text"
              @click="goView(data)"
            />
            <BaseButton
              :label="t('Edit')"
              icon="pencil"
              only-icon
              size="small"
              type="secondary-text"
              @click="goEdit(data)"
            />
            <BaseButton
              :label="t('Delete')"
              icon="delete"
              only-icon
              size="small"
              type="danger-text"
              @click="confirmDelete(data)"
            />
          </div>
        </template>
      </Column>
    </BaseTable>
    <BaseTable
      v-else
      :values="items"
      :is-loading="loading"
    >
      <Column :header="t('Title')">
        <template #body="{ data }">{{ data.title }}</template>
      </Column>
      <Column :exportable="false">
        <template #body="{ data }">
          <div class="text-end space-x-2 rtl:space-x-reverse">
            <BaseButton
              :label="t('View')"
              icon="eye"
              only-icon
              size="small"
              type="primary-text"
              @click="goClassView(data)"
            />
            <BaseButton
              :label="t('Edit')"
              icon="pencil"
              only-icon
              size="small"
              type="secondary-text"
              @click="goClassEdit(data)"
            />
          </div>
        </template>
      </Column>
    </BaseTable>
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from "vue"
import { useRoute, useRouter } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import BaseTable from "../../components/basecomponents/BaseTable.vue"
import { useConfirmation } from "../../composables/useConfirmation"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const { requireConfirmation } = useConfirmation()

const tabs = [
  { kind: "student", label: "Students" },
  { kind: "staff", label: "Staff" },
  { kind: "guardian", label: "Guardians" },
  { kind: "class", label: "Classes" },
]

const kind = ref(route.query.kind || "student")
const keyword = ref("")
const items = ref([])
const loading = ref(false)
const error = ref(false)

function selectKind(next) {
  kind.value = next
  router.replace({ name: "SisManagePeople", query: { kind: next } })
}

async function load() {
  loading.value = true
  error.value = false
  try {
    const data =
      "class" === kind.value
        ? await sisPeopleService.listClasses({ q: keyword.value })
        : await sisPeopleService.listPeople({ kind: kind.value, q: keyword.value })
    items.value = data.items || []
  } catch {
    error.value = true
  } finally {
    loading.value = false
  }
}

function goCreate() {
  if ("class" === kind.value) {
    router.push({ name: "SisClassCreate" })
    return
  }
  router.push({ name: "SisPersonCreate", query: { kind: kind.value } })
}

function goView(item) {
  router.push({ name: "SisPersonView", params: { id: item.id } })
}

function goEdit(item) {
  router.push({ name: "SisPersonEdit", params: { id: item.id }, query: { kind: kind.value } })
}

function goClassView(item) {
  router.push({ name: "SisClassView", params: { id: item.id } })
}

function goClassEdit(item) {
  router.push({ name: "SisClassEdit", params: { id: item.id } })
}

function confirmDelete(item) {
  requireConfirmation({
    message: t("Are you sure you want to delete this item?"),
    accept: async () => {
      await sisPeopleService.deletePerson(item.id)
      await load()
    },
  })
}

watch(
  () => route.query.kind,
  (value) => {
    if (value) {
      kind.value = value
    }
    load()
  },
)

onMounted(load)
</script>
