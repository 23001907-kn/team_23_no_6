<script setup>
import {ref,onMounted,onBeforeUnmount,watch} from 'vue'
import {Chart,registerables} from 'chart.js'
Chart.register(...registerables)
const props=defineProps({type:{type:String,required:true},labels:{type:Array,required:true},values:{type:Array,required:true},label:String})
const canvas=ref(null);let chart
function render(){chart?.destroy();chart=new Chart(canvas.value,{type:props.type,data:{labels:props.labels,datasets:[{label:props.label,data:props.values,backgroundColor:props.type==='bar'?'#1D4ED8':'rgba(29,78,216,.10)',borderColor:'#1D4ED8',borderWidth:2,borderRadius:5,tension:.35,fill:props.type==='line',pointRadius:3}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{color:'#475569'},grid:{color:'#e2e8f0'}},x:{ticks:{color:'#475569'},grid:{display:false}}}}})}
onMounted(render);watch(()=>[props.type,props.labels,props.values,props.label],render,{deep:true});onBeforeUnmount(()=>chart?.destroy())
</script><template><div class="chart-wrap"><canvas ref="canvas" :aria-label="label" role="img"></canvas></div></template>