<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="isEdit ? t('Edit') : t('Create')" />
    <form
      class="flex flex-col"
      @submit.prevent="save"
    >
      <BaseInputText
        v-if="!isEdit"
        id="sis-username"
        v-model="form.username"
        :label="t('Username')"
        name="username"
      />
      <BaseInputText
        v-if="!isEdit"
        id="sis-email"
        v-model="form.email"
        :label="t('Email')"
        name="email"
      />
      <BaseInputText
        v-if="!isEdit"
        id="sis-firstname"
        v-model="form.firstname"
        :label="t('First name')"
        name="firstname"
      />
      <BaseInputText
        v-if="!isEdit"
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
import { onMounted, reactive, ref } from "vue"
import { useRoute, useRouter } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import BaseMessage from "../../components/basecomponents/BaseMessage.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const kind = ref(route.query.kind || "student")
const error = ref("")
const form = reactive({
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
})

onMounted(async () => {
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
})

async function save() {
  error.value = ""
  try {
    const payload = { ...form, kind: kind.value }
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
