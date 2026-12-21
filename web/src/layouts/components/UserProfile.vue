<template>
  <ConfirmDialog ref="dialogRef" />

  <!-- ── Main User Trigger ── -->
  <div class="user-profile-trigger d-flex align-center gap-2 cursor-pointer rounded-pill pa-1 pe-sm-3 transition-swing">
    <VBadge
      dot
      location="bottom right"
      offset-x="2"
      offset-y="2"
      color="success"
    >
      <VAvatar size="38" class="user-avatar-trigger border">
        <VImg
          v-if="userPhoto(authUser)"
          :src="userPhoto(authUser)"
          cover
          position="top"
          alt="Avatar"
        />
        <span v-else class="text-sm font-weight-medium">{{ userInitials(authUser) }}</span>
      </VAvatar>
    </VBadge>

    <!-- Visible User Info on Desktops/Tablets, Hidden on Mobile -->
    <div class="d-none d-sm-flex flex-column text-start overflow-hidden line-height-1">
      <span class="text-subtitle-2 font-weight-bold text-high-emphasis text-truncate">
        {{ authUser?.name || 'User' }}
      </span>
      <span class="text-caption text-medium-emphasis text-truncate mt-0.5" style="max-width: 140px;">
        {{ authUser?.email || '' }}
      </span>
    </div>

    <VIcon
      icon="mdi-chevron-down"
      size="16"
      class="text-medium-emphasis d-none d-sm-inline ms-1"
    />

    <!-- ── Dropdown Menu ── -->
    <VMenu
      activator="parent"
      min-width="240"
      max-width="260"
      location="bottom end"
      offset="10px"
      transition="slide-y-transition"
    >
      <VCard class="rounded-sm border elevation-4 overflow-hidden">
        <VList density="comfortable" class="pa-2">
          <!-- User Profile Identity Header -->
          <VListItem class="pa-2 rounded-lg bg-surface-subtle mb-2">
            <template #prepend>
              <VAvatar size="40" variant="tonal" class="me-3 border">
                <VImg
                  v-if="userPhoto(authUser)"
                  :src="userPhoto(authUser)"
                  cover
                  position="top"
                />
                <span v-else class="text-sm font-weight-medium">{{ userInitials(authUser) }}</span>
              </VAvatar>
            </template>

            <VListItemTitle class="font-weight-bold text-subtitle-2 text-high-emphasis">
              {{ authUser?.name || 'User' }}
            </VListItemTitle>
            <VListItemSubtitle class="text-caption text-medium-emphasis text-truncate">
              {{ authUser?.email || '' }}
            </VListItemSubtitle>
          </VListItem>

          <VDivider class="my-1" />

          <!-- Account Settings Link -->
          <VListItem
            link
            rounded="lg"
            class="my-1"
            @click="navigate"
          >
            <template #prepend>
              <VIcon icon="mdi-account-cog-outline" size="19" class="me-2 text-medium-emphasis" />
            </template>
            <VListItemTitle class="text-body-2 font-weight-medium">
              {{ t.t('component.user_profile.my_account', 'My Account') }}
            </VListItemTitle>
          </VListItem>

          <VDivider class="my-1" />

          <!-- Logout Button -->
          <VListItem
            link
            rounded="lg"
            class="my-1 text-error logout-item"
            @click="logoutUser(authUser?.id)"
          >
            <template #prepend>
              <VIcon icon="mdi-logout" size="19" class="me-2 text-error" />
            </template>
            <VListItemTitle class="text-body-2 font-weight-bold text-error">
              {{ t.t('component.user_profile.sign_out', 'Sign Out') }}
            </VListItemTitle>
          </VListItem>
        </VList>
      </VCard>
    </VMenu>
  </div>

  <MyAccountDialog v-model="accountDialog" />
</template>

<script setup>
import { computed, ref } from "vue";
import { userPhoto, userInitials } from "@/utils/fileHref";
import ConfirmDialog from "@/components/customs/confirm/ConfirmDialog.vue";
import MyAccountDialog from "@/components/customs/user/MyAccountDialog.vue";
import { useAuthStore } from "@/stores/auth";
import { useTranslateStore } from "@/stores/translate";
import axiosInstance from "@/utils/axiosInstance";

const auth = useAuthStore();
const t = useTranslateStore();

const authUser = computed(() => auth.user);
const dialogRef = ref();
const accountDialog = ref(false);

const navigate = () => {
  accountDialog.value = true;
};

const logoutUser = async (userId) => {
  const confirm = await dialogRef.value.show({
    title: t.t('component.user_profile.confirm_sign_out_title', 'Confirm Sign Out'),
    message: t.t(
      'component.user_profile.confirm_sign_out_message',
      'Are you sure you want to sign out of your account?',
    ),
    type: "info",
  });

  if (confirm) {
    try {
      await axiosInstance.post(`/auth/logout`);
      window.location.href = "/login";
    } catch (error) {
      console.error("Error signing out:", error);
    }
  }
};
</script>

<style scoped>
.user-profile-trigger {
  background-color: transparent;
  transition: all 0.2s ease-in-out;
}

.user-profile-trigger:hover {
  background-color: rgba(var(--v-theme-on-surface), 0.05);
}

.user-avatar-trigger {
  transition: transform 0.2s ease;
}

.user-profile-trigger:hover .user-avatar-trigger {
  transform: scale(1.05);
}

.bg-surface-subtle {
  background-color: rgba(var(--v-theme-on-surface), 0.03);
}

.line-height-1 {
  line-height: 1.15;
}

.logout-item:hover {
  background-color: rgba(var(--v-theme-error), 0.08) !important;
}
</style>