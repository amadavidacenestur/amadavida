<script lang="ts" setup>
import type { CalendarRootEmits, CalendarRootProps, DateValue } from "reka-ui"
import type { HTMLAttributes, Ref } from "vue"
import { reactiveOmit, useVModel } from "@vueuse/core"
import { CalendarRoot, useDateFormatter, useForwardPropsEmits } from "reka-ui"
import { getLocalTimeZone, today } from "@internationalized/date"
import { createYear, createYearRange, toDate } from "reka-ui/date"
import { computed } from "vue"
import NativeSelect from "@/components/ui/native-select/NativeSelect.vue"
import NativeSelectOption from "@/components/ui/native-select/NativeSelectOption.vue"
import { cn } from "@/lib/utils"
import { CalendarCell, CalendarCellTrigger, CalendarGrid, CalendarGridBody, CalendarGridHead, CalendarGridRow, CalendarHeadCell, CalendarHeader, CalendarHeading, CalendarNextButton, CalendarPrevButton } from "."

const props = defineProps<CalendarRootProps & { class?: HTMLAttributes["class"], layout?: "month-and-year" }>()

const emits = defineEmits<CalendarRootEmits>()

const delegatedProps = reactiveOmit(props, "class", "layout", "placeholder")
const placeholder = useVModel(props, "placeholder", emits, {
  passive: true,
  defaultValue: props.defaultPlaceholder ?? today(getLocalTimeZone()),
}) as Ref<DateValue>
const formatter = useDateFormatter(props.locale ?? "en")
const years = computed(() => {
  const anchor = props.maxValue ?? props.defaultPlaceholder ?? today(getLocalTimeZone())
  const earliest = props.minValue ?? anchor.subtract({ years: 120 })
  const start = props.minValue ?? (placeholder.value.compare(earliest) < 0 ? placeholder.value : earliest)
  return createYearRange({
    start,
    end: props.maxValue ?? anchor.add({ years: 10 }),
  }).reverse()
})

function navigate(date: DateValue) {
  placeholder.value = props.maxValue && date.compare(props.maxValue) > 0 ? props.maxValue : date
}

const forwarded = useForwardPropsEmits(delegatedProps, emits)
</script>

<template>
  <CalendarRoot
    v-slot="{ grid, weekDays, date }"
    v-model:placeholder="placeholder"
    :class="cn('p-3', props.class)"
    v-bind="forwarded"
  >
    <CalendarHeader>
      <CalendarPrevButton />
      <div v-if="layout === 'month-and-year'" class="flex min-w-0 items-center justify-center gap-2">
        <NativeSelect
          aria-label="Mes"
          class="h-10 pl-2 pr-7"
          :model-value="date.month"
          @update:model-value="navigate(date.set({ month: Number($event) }))"
        >
          <NativeSelectOption
            v-for="month in createYear({ dateObj: date })"
            :key="month.month"
            :value="month.month"
            :disabled="Boolean(maxValue && month.set({ day: 1 }).compare(maxValue) > 0)"
          >
            {{ formatter.custom(toDate(month), { month: 'short' }) }}
          </NativeSelectOption>
        </NativeSelect>
        <NativeSelect
          aria-label="Año"
          class="h-10 pl-2 pr-7"
          :model-value="date.year"
          @update:model-value="navigate(date.set({ year: Number($event) }))"
        >
          <NativeSelectOption v-for="year in years" :key="year.year" :value="year.year">
            {{ year.year }}
          </NativeSelectOption>
        </NativeSelect>
      </div>
      <CalendarHeading v-else />
      <CalendarNextButton />
    </CalendarHeader>

    <div class="flex flex-col gap-y-4 mt-4 sm:flex-row sm:gap-x-4 sm:gap-y-0">
      <CalendarGrid v-for="month in grid" :key="month.value.toString()">
        <CalendarGridHead>
          <CalendarGridRow :class="layout && 'grid grid-cols-7'">
            <CalendarHeadCell
              v-for="day in weekDays" :key="day" :class="layout && 'w-full text-center'"
            >
              {{ day }}
            </CalendarHeadCell>
          </CalendarGridRow>
        </CalendarGridHead>
        <CalendarGridBody>
          <CalendarGridRow v-for="(weekDates, index) in month.rows" :key="`weekDate-${index}`" :class="['mt-2 w-full', layout && 'grid grid-cols-7']">
            <CalendarCell
              v-for="weekDate in weekDates"
              :key="weekDate.toString()"
              :date="weekDate"
            >
              <CalendarCellTrigger
                :day="weekDate"
                :month="month.value"
                :class="layout && 'h-10 w-full'"
              />
            </CalendarCell>
          </CalendarGridRow>
        </CalendarGridBody>
      </CalendarGrid>
    </div>
  </CalendarRoot>
</template>
