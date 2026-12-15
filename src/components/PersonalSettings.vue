<template>
	<div id="sendrec-personal-settings">
		<h2>SendRec</h2>
		<template v-if="initialState.instance_url">
			<p>{{ t('integration_sendrec', 'Generate a personal key under Settings > API Keys on {url} to search your videos.', { url: initialState.instance_url }) }}</p>
			<form class="field" @submit.prevent="onSave(apiKey.trim())">
				<label for="sendrec-api-key">{{ t('integration_sendrec', 'API key') }}</label>
				<input
					id="sendrec-api-key"
					v-model="apiKey"
					type="password"
					autocomplete="new-password"
					placeholder="sr_…">
				<button type="submit" :disabled="saving || !apiKey.trim()">
					{{ hasApiKey ? t('integration_sendrec', 'Replace key') : t('integration_sendrec', 'Save key') }}
				</button>
				<button
					v-if="hasApiKey"
					type="button"
					:disabled="saving"
					@click="onSave('')">
					{{ t('integration_sendrec', 'Remove key') }}
				</button>
			</form>
		</template>
		<p v-else>
			{{ t('integration_sendrec', 'Ask your administrator to configure the SendRec instance URL.') }}
		</p>
		<div class="field">
			<input
				id="sendrec-search-enabled"
				v-model="searchEnabled"
				type="checkbox"
				:disabled="saving"
				@change="onSave()">
			<label for="sendrec-search-enabled">
				{{ t('integration_sendrec', 'Enable unified search for SendRec videos') }}
			</label>
		</div>
		<div class="field">
			<input
				id="sendrec-link-preview-enabled"
				v-model="linkPreviewEnabled"
				type="checkbox"
				:disabled="saving"
				@change="onSave()">
			<label for="sendrec-link-preview-enabled">
				{{ t('integration_sendrec', 'Enable link previews for SendRec watch URLs') }}
			</label>
		</div>
	</div>
</template>

<script>
import axios from '@nextcloud/axios'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { generateUrl } from '@nextcloud/router'

export default {
	name: 'PersonalSettings',
	props: {
		initialState: {
			type: Object,
			default: () => ({}),
		},
	},

	data() {
		return {
			apiKey: '',
			hasApiKey: this.initialState.has_api_key,
			saving: false,
			searchEnabled: this.initialState.search_enabled !== false,
			linkPreviewEnabled: this.initialState.link_preview_enabled !== false,
		}
	},

	methods: {
		async onSave(apiKey) {
			this.saving = true
			try {
				await axios.put(generateUrl('/apps/integration_sendrec/personal-config'), {
					instanceUrl: this.initialState.instance_url,
					apiKey,
					searchEnabled: this.searchEnabled,
					linkPreviewEnabled: this.linkPreviewEnabled,
				})
				if (apiKey !== undefined) {
					this.hasApiKey = apiKey !== ''
					this.apiKey = ''
				}
				showSuccess(this.t('integration_sendrec', 'SendRec preferences saved'))
			} catch {
				showError(this.t('integration_sendrec', 'Failed to save SendRec preferences'))
			} finally {
				this.saving = false
			}
		},
	},
}
</script>

<style scoped>
.field {
	margin: 12px 0;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
}
</style>
