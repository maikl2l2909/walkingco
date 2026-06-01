import React, {useEffect, useState} from 'react';
import {Icon, Select, TextField} from "@shopify/polaris";
import {
  DeleteMajorMonotone
} from '@shopify/polaris-icons';
import * as PropTypes from "prop-types";
import ConcatenationCondition from "./ConcatenationCondition";
import AutocompleteBuilder from './AutocompleteBuilder';

const ConditionRow = ({
                        storeId,
                        api,
                        condition,
                        isGroup,
                        length,
                        index,
                        groupIndex,
                        onElementChange,
                        onRemove,
                      }) => {

  const [selectedFieldType, setSelectedFieldType] = useState('');

  const options = [
    {label: 'Product name', value: 'product_name', type: 'string'},
    {label: 'Color', value: 'color', type: 'string'},
    {label: 'Vendor', value: 'vendor', type: 'string'},
    {label: 'Class', value: 'class', type: 'string'},
    {label: 'Division', value: 'division', type: 'string'},
    {label: 'Department', value: 'department', type: 'string'},
    {label: 'Tag', value: 'tag', type: 'partial'},
    {label: 'Category', value: 'category', type: "partial"},
    {label: 'Inventory quantity', value: 'inventory_quantity', type: 'number'},
    {label: 'ISR', value: 'isr', type: 'number'},
    {label: 'Price', value: 'price', type: 'number'},
    {label: 'On Sale', value: 'on_sale', type: 'boolean'},
    {label: 'Created At', value: 'created_at', type: 'date'},
  ];

  const autocompleteFields = ['color', 'vendor', 'class', 'division', 'department', 'tag', 'category'];
  const stringConditions = ['=', '!=', 'starts_with', 'ends_with', 'contains', 'not_contains'];
  const partialConditions = ['=', '!='];
  const numberConditions = ['=', '!=', '>', '<'];
  const dateConditions = ['>', '<', 'interval'];
  const booleanConditions = ['='];
  const conditionOptions = [
    {label: 'is equal to', value: '='},
    {label: 'is not equal to', value: '!='},
    {label: 'is greater than', value: '>'},
    {label: 'is less than', value: '<'},
    {label: 'starts with', value: 'starts_with'},
    {label: 'ends with', value: 'ends_with'},
    {label: 'contains', value: 'contains'},
    {label: 'does not contains', value: 'not_contains'},
    {label: 'days ago', value: 'interval'}
  ];

  useEffect(() => {
    const selectedField = options.filter(option => {
      return option.value === condition.field;
    });

    setSelectedFieldType(selectedField[0].type);
  }, [condition.field]);

  const handleElementChange = (value, index, groupIndex, event) => {
    if (isGroup) {
      return onElementChange(value, index, groupIndex, event);
    } else {
      return onElementChange(value, index, event);
    }
  };

  const deleteGroupRow = length > 2 ? (
    <span onClick={() => onRemove(index, groupIndex)}>
          <Icon source={DeleteMajorMonotone}/>
        </span>
  ) : null;

  const deleteRow = length > 1 ? (
    <span onClick={() => onRemove(index)}>
              <Icon source={DeleteMajorMonotone}/>
            </span>
  ) : null;

  const concatenationCondition = index === 0 || groupIndex === 0 ? null : (
    <ConcatenationCondition
      index={index}
      groupIndex={groupIndex}
      isGroup={isGroup}
      onElementChange={onElementChange}
      value={condition.addCondition}
    />
  );

  const prepareConditionOptions = () => {
    return conditionOptions.filter(option => {
      switch (selectedFieldType) {
        case 'string':
          return stringConditions.indexOf(option.value) !== -1;
        case 'partial':
          return partialConditions.indexOf(option.value) !== -1;
        case 'number':
          if (option.value === 'ends_with' && condition.field === 'price') {
            return true;
          }
          return numberConditions.indexOf(option.value) !== -1;
        case 'boolean':
          return booleanConditions.indexOf(option.value) !== -1;
        case 'date':
          return dateConditions.indexOf(option.value) !== -1;
      }
    });
  };

  return (
    <React.Fragment>
      {concatenationCondition}
      <div className="automated-row-wrapper">
        <Select
          label=""
          options={options}
          name="field"
          onChange={(value) => handleElementChange(value, index, groupIndex, event)}
          value={condition.field}
        />
        <Select
          label=""
          options={prepareConditionOptions()}
          name="condition"
          onChange={(value) => handleElementChange(value, index, groupIndex, event)}
          value={condition.condition}
        />
        {condition.field === 'on_sale' ? (
          <Select
            label=""
            options={[
              {label: 'Yes', value: true},
              {label: 'No', value: false, disabled: isGroup},
            ]}
            onChange={(value) => {
              value = value === 'true';
              handleElementChange(value, index, groupIndex, event)
            }}
            name="value"
            value={condition.value}
          />
        ) : (
          <AutocompleteBuilder
            storeId={+storeId}
            api={api}
            params={condition}
            fields={autocompleteFields}
            conditions={partialConditions}
            onHandleChange={(value) => handleElementChange(value, index, groupIndex, event)}
          />
        )}

        {isGroup ? deleteGroupRow : deleteRow}
      </div>
    </React.Fragment>
  );
};

ConditionRow.propTypes = {
  storeId: PropTypes.number,
  api: PropTypes.object,
  condition: PropTypes.object.isRequired,
  isGroup: PropTypes.bool,
  length: PropTypes.number.isRequired,
  index: PropTypes.number.isRequired,
  groupIndex: PropTypes.number,
  onElementChange: PropTypes.func.isRequired,
  onRemove: PropTypes.func.isRequired,
};

export default ConditionRow;
