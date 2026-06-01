import React from 'react';
import PropTypes from 'prop-types';
import {
  RadioButton,
  Stack,
  TextStyle,
  TextField,
  FormLayout,
} from '@shopify/polaris';
import {COLLECTION_SORT_TYPES} from "../../../../constants";

const Sorting = ({sort_order, downWeightFactor, isManualInactive, onSortChange}) => {
  const downweightTextField = <TextField
    id="downWeightFactor"
    label="Down Weight Factor"
    type="text"
    value={downWeightFactor}
    placeholder="From 0 to 1"
    onChange={(value, id) => onSortChange(value, id, event)}
  />;
  const downWeightForBestSellers = sort_order === COLLECTION_SORT_TYPES.bestSellers ? downweightTextField : null;
  const downWeightForGrossMargin = sort_order === COLLECTION_SORT_TYPES.grossMargin ? downweightTextField : null;

  return (
    <div className="collection-sorting">
      <TextStyle variation="strong">Sorting Method:</TextStyle>
      <FormLayout.Group>
        <Stack vertical>
          <RadioButton
           label="Use TWC Custom sort"
           id={COLLECTION_SORT_TYPES.bestSellers}
           name="sort_order"
           checked={sort_order === COLLECTION_SORT_TYPES.bestSellers}
           onChange={(value, id) => onSortChange(value, id, event)}
          />
          {downWeightForBestSellers}
          <span title={isManualInactive ? 'Manual sorting is not available yet' : ''}>
          <RadioButton
            label="Sort Products Manually"
            id={COLLECTION_SORT_TYPES.manual}
            name="sort_order"
            disabled={isManualInactive}
            checked={sort_order === COLLECTION_SORT_TYPES.manual}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          </span>
          <RadioButton
            label="Sort By Created Date Desc"
            id={COLLECTION_SORT_TYPES.dateDesc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.dateDesc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          <RadioButton
            label="Sort By Price Desc"
            id={COLLECTION_SORT_TYPES.priceDesc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.priceDesc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          <RadioButton
            label="Sort By Gross Margin"
            id={COLLECTION_SORT_TYPES.grossMargin}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.grossMargin}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          {downWeightForGrossMargin}
        </Stack>
        <Stack vertical>
          <RadioButton
            label="Sort By Title A-Z"
            id={COLLECTION_SORT_TYPES.titleAsc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.titleAsc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          <RadioButton
            label="Sort By Title Z-A"
            id={COLLECTION_SORT_TYPES.titleDesc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.titleDesc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          <RadioButton
            label="Sort By Created Date Asc"
            id={COLLECTION_SORT_TYPES.dateAsc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.dateAsc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
          <RadioButton
            label="Sort By Price Asc"
            id={COLLECTION_SORT_TYPES.priceAsc}
            name="sort_order"
            checked={sort_order === COLLECTION_SORT_TYPES.priceAsc}
            onChange={(value, id) => onSortChange(value, id, event)}
          />
        </Stack>
      </FormLayout.Group>
    </div>
  );
};

Sorting.propTypes = {
  sort_order: PropTypes.string.isRequired,
  onSortChange: PropTypes.func.isRequired
};

export default Sorting;