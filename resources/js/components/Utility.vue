<script setup>
import { Head, router } from '@statamic/cms/inertia';
import { Header, Button, Panel, Card, PanelHeader, Heading, Description, Alert } from '@statamic/cms/ui';
import { defineProps, ref } from 'vue';

const props = defineProps({
  error: String,
  lastUpdate: String,
  locale: String,
  places: Array
});

const rtf = new Intl.RelativeTimeFormat('en', {numeric: 'auto'})
const units = {
  year: 24 * 60 * 60 * 1000 * 365,
  month: 24 * 60 * 60 * 1000 * 365 / 12,
  day: 24 * 60 * 60 * 1000,
  hour: 60 * 60 * 1000,
  minute: 60 * 1000,
  second: 1000
}

function getRelativeTime(d1, d2 = new Date()) {
  if (d1 < 0) return "-";
  const elapsed = d1 - d2
  for (const u in units)
    if (Math.abs(elapsed) > units[u] || u === 'second')
      return rtf.format(Math.round(elapsed / units[u]), u)
}

function getPlaceLink(placeSlug) {
  const filterJSON = {
    "fields":{
      is_from_crawler: {value: "true"},
      place: {operator:"like","term":["google-review-places::" + placeSlug]},
    }
  };
  const filters = btoa(JSON.stringify(filterJSON));
  return `/cp/collections/google-reviews?filters=${filters}`;
}

const lastUpdateRelative = ref(0);
function updateRelativeTime() {
  lastUpdateRelative.value = getRelativeTime(new Date(props.lastUpdate * 1000));
}

setInterval(updateRelativeTime, 1000);
updateRelativeTime();

const updating = ref(false);
async function update() {
  updating.value = true;
  router.post(cp_url('utilities/google-reviews/update'), {}, {
    onFinish: () => {
      updating.value = false;
    }
  })
}

function crawl() {

}
</script>

<template>
  <Head title="Google Reviews" />

  <Header title="Google Reviews" icon="favorite-stars">
  </Header>

  <Panel>
    <Card>
      <div class="flex flex-wrap items-start justify-between gap-3">

        <div class="text-sm">
          <b>Last update:</b> {{ lastUpdateRelative }}<br>
          <b>Locale:</b> <span>{{ locale.toUpperCase() }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <Button :loading="updating" @click="update()" text="Update Reviews" variant="primary" />
          <a href="/cp/collections/google-reviews">
            <Button icon-append="chevron-right" text="Show all Reviews" variant="default" />
          </a>
        </div>
      </div>

      <div v-if="error" class="mt-2">
        <Alert variant="error" icon="alert-warning-exclamation-mark">
          <h4>Failed to fetch reviews</h4>
          <p>{{ error }}</p>
        </Alert>
      </div>

    </Card>
  </Panel>

  <Panel>
    <PanelHeader>
      <Heading>Places</Heading>
      <Description>
        You can add or remove places under <a href="/cp/taxonomies/google-review-places">Taxonomies > Google Review Places</a>.
      </Description>
    </PanelHeader>
    <div class="flex flex-col gap-2">
      <Card v-for="place in places" :key="place.slug">
        <div>
          <div class="flex flex-wrap gap-4 w-full justify-between text-sm">
            <a :href="`/cp/taxonomies/google-review-places/terms/${ place.slug }`">
              <h3 class="font-bold">{{ place.name }}</h3>
              <p class="text-gray dark:text-dark-150">
                Place ID: {{ place.place_id }}
              </p>
            </a>
            <div v-if="!place.error" class="flex gap-6 items-center">
              <div class="">
                <div class="font-bold">{{ place.stored_reviews }} / {{ place.total_reviews }}</div>
                <div class="text-gray dark:text-dark-150">Reviews fetched</div>
              </div>
              <a :href="getPlaceLink(place.slug)">
                <Button icon-append="chevron-right" text="Show Reviews" variant="default" />
              </a>
            </div>
          </div>
          <div v-if="place.error" class="mt-2">
            <Alert variant="error" icon="alert-warning-exclamation-mark">
              <h4>Failed to fetch reviews for this place</h4>
              <p>{{ place.error }}</p>
            </Alert>
          </div>
        </div>
      </Card>
    </div>
  </Panel>

</template>