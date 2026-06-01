import React, {useState, useCallback} from "react";
import {Select} from "@shopify/polaris";

function Availability({onChangeParams}) {
  const [selected, setSelected] = useState('0');
  
  const handleSelectChange = useCallback((value) => {
    setSelected(value);
    onChangeParams({availability: value})
  }, []);
  
  const options = [
    {label: 'In stock', value: '1'},
    {label: 'All', value: '0'},
  ];
  
  return (
    <Select
      label="Availability:"
      labelInline
      options={options}
      onChange={handleSelectChange}
      value={selected}
    />
  );
}

export default Availability;