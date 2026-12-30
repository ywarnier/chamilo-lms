<template>
  <div class="flex flex-col gap-6">
    <SectionHeader :title="isEdit ? t('Edit') : t('Create')" />
    <form
      class="flex flex-col"
      @submit.prevent="save"
    >
      <BaseInputText
        id="sis-class-title"
        v-model="form.title"
        :label="t('Title')"
        name="title"
      />
      <BaseInputText
        id="sis-class-description"
        v-model="form.description"
        :label="t('Description')"
        name="description"
      />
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
import { onMounted, reactive } from "vue"
import { useRoute, useRouter } from "vue-router"
import { useI18n } from "vue-i18n"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseInputText from "../../components/basecomponents/BaseInputText.vue"
import sisPeopleService from "../../services/sisPeopleService"

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const form = reactive({ title: "", description: "" })

onMounted(async () => {
  if (!isEdit) {
    return
  }
  const data = await sisPeopleService.getClass(route.params.id)
  form.title = data.title || ""
  form.description = data.description || ""
})

async function save() {
  if (isEdit) {
    await sisPeopleService.updateClass(route.params.id, form)
  } else {
    await sisPeopleService.createClass(form)
  }
  router.push({ name: "SisManagePeople", query: { kind: "class" } })
}

function goBack() {
  router.push({ name: "SisManagePeople", query: { kind: "class" } })
}
</script>
