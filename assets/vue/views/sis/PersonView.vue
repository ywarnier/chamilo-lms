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
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Organisation") }}</dt>
        <dd>{{ person.organisationName || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Enrollment date") }}</dt>
        <dd>{{ person.enrolledAt || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Leaving date") }}</dt>
        <dd>{{ person.leftAt || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Pupil status") }}</dt>
        <dd>{{ person.pupilStatus || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Education level") }}</dt>
        <dd>{{ person.educationLevel || "-" }}</dd>
      </div>
      <div>
        <dt class="text-caption font-semibold text-gray-90">{{ t("Implantation") }}</dt>
        <dd>{{ person.implantation || "-" }}</dd>
      </div>
    </dl>
    <BaseButton
      :label="t('Edit')"
      type="secondary"
      @click="goEdit"
    />
    <div
      v-if="person?.student"
      class="flex flex-col gap-4"
    >
      <SectionHeader :title="t('Guardians')" />
      <BaseTable :values="guardians">
        <Column :header="t('Name')">
          <template #body="{ data }">{{ data.guardianName }}</template>
        </Column>
        <Column :header="t('Relationship')">
          <template #body="{ data }">{{ data.relationshipType }}</template>
        </Column>
        <Column :exportable="false">
          <template #body="{ data }">
            <BaseButton
              :label="t('Delete')"
              icon="delete"
              only-icon
              size="small"
              type="danger-text"
              @click="removeGuardian(data.id)"
            />
          </template>
        </Column>
      </BaseTable>
      <div class="flex flex-wrap gap-2">
        <BaseButton
          :label="t('Existing user')"
          :type="'existing' === guardianMode ? 'primary' : 'tertiary-alternative'"
          @click="guardianMode = 'existing'"
        />
        <BaseButton
          :label="t('New user')"
          :type="'new' === guardianMode ? 'primary' : 'tertiary-alternative'"
          @click="guardianMode = 'new'"
        />
      </div>
      <BaseAutocomplete
        v-if="'existing' === guardianMode"
        id="sis-guardian-picker"
        v-model="pickedGuardian"
        :label="t('Search a user')"
        :search="searchGuardians"
        option-label="label"
      />
      <BaseInputText
        v-if="'new' === guardianMode"
        id="sis-guardian-username"
        v-model="guardianForm.username"
        :label="t('Username')"
        name="guardianUsername"
      />
      <BaseInputText
        v-if="'new' === guardianMode"
        id="sis-guardian-email"
        v-model="guardianForm.email"
        :label="t('Email')"
        name="guardianEmail"
      />
      <BaseInputText
        v-if="'new' === guardianMode"
        id="sis-guardian-firstname"
        v-model="guardianForm.firstname"
        :label="t('First name')"
        name="guardianFirstname"
      />
      <BaseInputText
        v-if="'new' === guardianMode"
        id="sis-guardian-lastname"
        v-model="guardianForm.lastname"
        :label="t('Last name')"
        name="guardianLastname"
      />
      <BaseInputText
        id="sis-relationship"
        v-model="guardianForm.relationshipType"
        :label="t('Relationship')"
        name="relationshipType"
      />
      <BaseButton
        :label="t('Add')"
        type="success"
        @click="linkGuardian"
      />
    </div>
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
import BaseTable from "../../components/basecomponents/BaseTable.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const person = ref(null)
const guardians = ref([])
const guardianMode = ref("existing")
const pickedGuardian = ref(null)
const guardianForm = reactive({
  username: "",
  email: "",
  firstname: "",
  lastname: "",
  relationshipType: "parent",
})
const title = computed(() =>
  person.value ? `${person.value.firstname} ${person.value.lastname}` : t("People management"),
)

onMounted(load)

async function load() {
  person.value = await sisPeopleService.getPerson(route.params.id)
  if (person.value?.student) {
    const data = await sisPeopleService.listGuardians({ student: person.value.userId })
    guardians.value = data.items || []
  }
}

function goEdit() {
  router.push({ name: "SisPersonEdit", params: { id: route.params.id } })
}

async function searchGuardians(query) {
  const data = await sisPeopleService.searchUsers({
    q: query,
    kind: "guardian_link",
    student: person.value.userId,
  })
  return data.items || []
}

async function linkGuardian() {
  const payload = {
    studentUserId: person.value.userId,
    relationshipType: guardianForm.relationshipType,
  }
  if ("existing" === guardianMode.value) {
    payload.guardianUserId = pickedGuardian.value?.id
  } else {
    payload.guardianUsername = guardianForm.username
    payload.guardianEmail = guardianForm.email
    payload.guardianFirstname = guardianForm.firstname
    payload.guardianLastname = guardianForm.lastname
  }
  await sisPeopleService.createGuardian(payload)
  pickedGuardian.value = null
  await load()
}

async function removeGuardian(id) {
  await sisPeopleService.deleteGuardian(id)
  await load()
}
</script>
