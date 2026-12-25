<template>
  <SectionHeader
    :title="t('Session subscription requests')"
    :show-student-view-button="false"
  />
  <div class="flex flex-wrap items-end gap-x-4">
    <BaseSelect
      id="request_status"
      v-model="status"
      name="request_status"
      :label="t('Status')"
      :options="statusOptions"
    />
    <BaseButton
      v-if="sessionId"
      :label="t('All sessions')"
      :route="{ name: 'SessionSubscriptionQueue' }"
      icon="back"
      type="tertiary-alternative"
      class="mb-5"
    />
  </div>
  <SubscriptionRequestList
    list="queue"
    :filters="filters"
  />
</template>

<script setup>
import { computed, ref } from "vue"
import { useI18n } from "vue-i18n"
import { useRoute } from "vue-router"
import BaseButton from "../../components/basecomponents/BaseButton.vue"
import BaseSelect from "../../components/basecomponents/BaseSelect.vue"
import SectionHeader from "../../components/layout/SectionHeader.vue"
import SubscriptionRequestList from "../../components/sessionsubscription/SubscriptionRequestList.vue"
import { STATUS } from "../../services/sessionSubscriptionService"
import { useSubscriptionRequestStatus } from "../../composables/useSubscriptionRequestStatus"

const { t } = useI18n()
const route = useRoute()
const { statusLabel } = useSubscriptionRequestStatus()

const status = ref(STATUS.PENDING_ADMIN)
const statusOptions = computed(() => [
  // 0 lists every status.
  { value: 0, label: t("All") },
  ...Object.values(STATUS).map((value) => ({ value, label: statusLabel(value) })),
])
const sessionId = computed(() => Number(route.query.sessionId) || 0)
const filters = computed(() => ({ status: status.value, sessionId: sessionId.value }))
</script>
