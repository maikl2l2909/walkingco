import {Select} from "@shopify/polaris";
import React from "react";
import * as PropTypes from "prop-types";

const ConcatenationCondition = ({index, groupIndex, onElementChange, isGroup, value}) => {
  const handleElementChange = (value, index, groupIndex, event) => {
    if (isGroup) {
      return onElementChange(value, index, groupIndex, event);
    } else {
      return onElementChange(value, index, event);
    }
  };

  const betweenOptions = [
    {label: 'AND', value: 'and'},
    {label: 'OR', value: 'OR'},
  ];

  return (
    <div className="automated-row-wrapper">
      <Select
        label=""
        options={betweenOptions}
        name="addCondition"
        onChange={(value) => handleElementChange(value, index, groupIndex, event)}
        value={value}
      />
    </div>
  );
};

ConcatenationCondition.propTypes = {
  index: PropTypes.number.isRequired,
  groupIndex: PropTypes.number,
  onElementChange: PropTypes.func.isRequired,
  isGroup: PropTypes.bool,
  value: PropTypes.string.isRequired,
};

export default ConcatenationCondition;
