<script setup>
import AppIcon from './AppIcon.vue'
defineProps({label:String,value:[String,Number],hint:String,icon:String})
</script><template><article class="stat-card"><div class="stat-top"><span>{{label}}</span><span class="stat-icon"><AppIcon :name="icon" :size="20" /></span></div><strong>{{value}}</strong><small v-if="hint">{{hint}}</small></article></template>