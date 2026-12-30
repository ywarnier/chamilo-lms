<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="isEdit ? t('Edit') : t('Create')" />
    <form
      class="flex flex-col"
      @submit.prevent="save"
    >
      <div
        v-if="!isEdit"
        class="mb-5 flex flex-wrap gap-2"
      >
        <BaseButton
          :label="t('Existing user')"
          :type="'existing' === mode ? 'primary' : 'tertiary-alternative'"
          @click="mode = 'existing'"
        />
        <BaseButton
          :label="t('New user')"
          :type="'new' === mode ? 'primary' : 'tertiary-alternative'"
          @click="mode = 'new'"
        />
      </div>
      <BaseAutocomplete
        v-if="!isEdit && 'existing' === mode"
        id="sis-user-picker"
        v-model="pickedUser"
        :label="t('Search a user')"
        :search="searchUsers"
        option-label="label"
        @item-select="onUserPicked"
      />
      <BaseInputText
        v-if="!isEdit && 'new' === mode"
        id="sis-username"
        v-model="form.username"
        :label="t('Username')"
        name="username"
      />
      <BaseInputText
        v-if="!isEdit && 'new' === mode"
        id="sis-email"
        v-model="form.email"
        :label="t('Email')"
        name="email"
      />
      <BaseInputText
        v-if="!isEdit && 'new' === mode"
        id="sis-firstname"
        v-model="form.firstname"
        :label="t('First name')"
        name="firstname"
      />
      <BaseInputText
        v-if="!isEdit && 'new' === mode"
        id="sis-lastname"
        v-model="form.lastname"
        :label="t('Last name')"
        name="lastname"
      />
      <BaseInputText
        v-if="'student' === kind"
        id="sis-student-number"
        v-model="form.studentNumber"
        :label="t('Student number')"
        name="studentNumber"
      />
      <BaseInputText
        v-if="'staff' === kind"
        id="sis-staff-number"
        v-model="form.staffNumber"
        :label="t('Staff number')"
        name="staffNumber"
      />
      <BaseInputText
        v-if="'staff' === kind"
        id="sis-job-title"
        v-model="form.jobTitle"
        :label="t('Job title')"
        name="jobTitle"
      />
      <BaseInputText
        v-if="'staff' === kind"
        id="sis-contract-type"
        v-model="form.contractType"
        :label="t('Contract type')"
        name="contractType"
      />
      <BaseInputText
        id="sis-national-register"
        v-model="form.nationalRegisterNumber"
        :label="t('National register number')"
        name="nationalRegisterNumber"
      />
      <BaseInputText
        id="sis-cfwb-id"
        v-model="form.cfwbId"
        :label="t('CFWB identifier')"
        name="cfwbId"
      />
      <BaseSelect
        v-if="'student' === kind"
        id="sis-organisation"
        v-model="form.organisationId"
        :label="t('Organisation')"
        name="organisationId"
        :options="organisationOptions"
        allow-clear
      />
      <div
        v-if="'student' === kind"
        class="mb-5 flex flex-wrap items-end gap-4"
      >
        <BaseInputText
          id="sis-organisation-name"
          v-model="newOrganisationName"
          :label="t('New organisation')"
          name="organisationName"
        />
        <BaseButton
          :label="t('Add')"
          type="success"
          @click="addOrganisation"
        />
      </div>
      <BaseInputText
        v-if="'student' === kind"
        id="sis-enrolled-at"
        v-model="form.enrolledAt"
        :label="t('Enrollment date')"
        name="enrolledAt"
      />
      <BaseInputText
        v-if="'student' === kind"
        id="sis-left-at"
        v-model="form.leftAt"
        :label="t('Leaving date')"
        name="leftAt"
      />
      <BaseSelect
        v-if="'student' === kind"
        id="sis-pupil-status"
        v-model="form.pupilStatus"
        :label="t('Pupil status')"
        name="pupilStatus"
        :options="statusOptions"
        allow-clear
      />
      <BaseSelect
        v-if="'student' === kind"
        id="sis-education-level"
        v-model="form.educationLevel"
        :label="t('Education level')"
        name="educationLevel"
        :options="levelOptions"
        allow-clear
      />
      <BaseInputText
        v-if="'student' === kind"
        id="sis-implantation"
        v-model="form.implantation"
        :label="t('Implantation')"
        name="implantation"
      />
      <BaseMessage
        v-if="error"
        type="danger"
      >
        {{ error }}
      </BaseMessage>
      <div class="flex gap-2">
        <BaseButton
          :label="t('Save')"
          type="success"
          @click="save"
        />
        <BaseButton
          :label="t('Cancel')"
          type="tertiary-alternative"
          @click="goBack"
        />
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue"
import { useRoute, useRouter } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseAutocomplete from "../../components/basecomponents/BaseAutocomplete.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import BaseSelect from "../../components/basecomponents/BaseSelect.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const kind = ref(route.query.kind || "student")
const mode = ref("existing")
const error = ref("")
const pickedUser = ref(null)
const organisations = ref([])
const newOrganisationName = ref("")
const form = reactive({
  userId: null,
  username: "",
  email: "",
  firstname: "",
  lastname: "",
  studentNumber: "",
  staffNumber: "",
  jobTitle: "",
  contractType: "",
  nationalRegisterNumber: "",
  cfwbId: "",
  organisationId: null,
  enrolledAt: "",
  leftAt: "",
  pupilStatus: null,
  educationLevel: null,
  implantation: "",
})

const organisationOptions = computed(() => organisations.value.map((item) => ({ label: item.name, value: item.id })))
const statusOptions = computed(() => [
  { label: t("Regular pupil"), value: "regular" },
  { label: t("Free pupil"), value: "free" },
])
const levelOptions = computed(() => [
  { label: t("Nursery education"), value: "nursery" },
  { label: t("Primary education"), value: "primary" },
  { label: t("Secondary education"), value: "secondary" },
  { label: t("Other"), value: "other" },
])

onMounted(async () => {
  await loadOrganisations()
  if (!isEdit) {
    return
  }
  const data = await sisPeopleService.getPerson(route.params.id)
  kind.value = data.staff ? "staff" : data.guardian && !data.student ? "guardian" : "student"
  form.studentNumber = data.studentNumber || ""
  form.staffNumber = data.staffNumber || ""
  form.jobTitle = data.jobTitle || ""
  form.contractType = data.contractType || ""
  form.nationalRegisterNumber = data.nationalRegisterNumber || ""
  form.cfwbId = data.cfwbId || ""
  form.organisationId = data.organisationId || null
  form.enrolledAt = data.enrolledAt || ""
  form.leftAt = data.leftAt || ""
  form.pupilStatus = data.pupilStatus || null
  form.educationLevel = data.educationLevel || null
  form.implantation = data.implantation || ""
})

async function loadOrganisations() {
  const data = await sisPeopleService.listOrganisations()
  organisations.value = data.items || []
}

async function searchUsers(query) {
  const data = await sisPeopleService.searchUsers({ q: query, kind: kind.value })
  return data.items || []
}

function onUserPicked(event) {
  form.userId = event.value?.id || null
}

async function addOrganisation() {
  const name = newOrganisationName.value.trim()
  if (!name) {
    return
  }
  const created = await sisPeopleService.createOrganisation({ name })
  newOrganisationName.value = ""
  await loadOrganisations()
  form.organisationId = created.id
}

async function save() {
  error.value = ""
  try {
    const payload = { ...form, kind: kind.value }
    if (!isEdit && "existing" === mode.value) {
      payload.userId = form.userId || pickedUser.value?.id
    }
    if (isEdit) {
      await sisPeopleService.updatePerson(route.params.id, payload)
    } else {
      await sisPeopleService.createPerson(payload)
    }
    router.push({ name: "SisManagePeople", query: { kind: kind.value } })
  } catch (e) {
    error.value = e?.response?.data?.detail || e?.response?.data?.message || t("An error occurred")
  }
}

function goBack() {
  router.push({ name: "SisManagePeople", query: { kind: kind.value } })
}
</script>
