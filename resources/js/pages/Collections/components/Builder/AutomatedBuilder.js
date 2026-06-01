import React, {useEffect, useState} from 'react';
import * as PropTypes from 'prop-types';
import {
  Button,
  Icon,
} from "@shopify/polaris";
import {
  DeleteMajorMonotone
} from '@shopify/polaris-icons';
import ConditionRow from "./ConditionRow";
import ConcatenationCondition from "./ConcatenationCondition";


const AutomatedBuilder = ({storeId, api, automatedConditions, setCondition}) => {
  const [conditions, setConditions] = useState([{field: 'product_name', condition: '=', value: ''}]);

  useEffect(() => {
    setCondition(conditions);
  }, [conditions]);

  const addCondition = () => {
    setConditions([...automatedConditions, {field: 'product_name', condition: '=', value: '', addCondition: 'and'}]);
  };

  const addConditionGroup = () => {
    setConditions([...automatedConditions, {
        group: [
          {
            field: 'product_name',
            condition: '=',
            value: '',
          },
          {
            field: 'product_name',
            condition: '=',
            value: '',
            addCondition: 'and',
          }
        ],
        addCondition: 'and',
        isGroup: true
      }]
    );
  };

  const addConditionForGroup = (index) => {
    setConditions([
      ...automatedConditions.slice(0, index),
      Object.assign(automatedConditions[index], {
        ['group']: [...automatedConditions[index]['group'], {
          field: 'product_name',
          condition: '=',
          value: '',
          addCondition: 'and',
        }]
      }),
      ...automatedConditions.slice(index + 1, automatedConditions.length)
    ]);
  };

  const removeCondition = (index) => {
    setConditions(prevState => {
      if (automatedConditions.length > 1) {
        return [
          ...automatedConditions.slice(0, index),
          ...automatedConditions.slice(index + 1, automatedConditions.length)
        ]
      }

      return prevState;
    });
  };

  const removeConditionFromGroup = (index, groupIndex) => {
    setConditions(prevState => {
      if (automatedConditions[index]['group'].length > 2) {
        return [
          ...automatedConditions.slice(0, index),
          Object.assign(automatedConditions[index], {
            ['group']: [
              ...automatedConditions[index]['group'].slice(0, groupIndex),
              ...automatedConditions[index]['group'].slice(groupIndex + 1, automatedConditions[index]['group'].length)
            ]
          }),
          ...automatedConditions.slice(index + 1, automatedConditions.length)
        ];
      }

      return prevState;
    });
  };

  const getUpdatedField = (value, event, index) => {
    const updatedField = {[event.target.name ? event.target.name : 'value']: value};
    if (event.target.name === 'field') {
      updatedField.value = (updatedField.field && updatedField.field === 'on_sale') ? true : '';
    }
    if (event.target.name === 'field' || event.target.type === 'button') {
      if (updatedField.hasOwnProperty('field') && updatedField.field === 'created_at') {
        updatedField.condition = '>';
      } else {
        updatedField.condition = '=';
      }
    }

    return updatedField;
  };

  const handleConditionChange = (value, index, event) => {
    const updatedField = getUpdatedField(value, event, index);
    setConditions([
      ...automatedConditions.slice(0, index),
      Object.assign(automatedConditions[index], updatedField),
      ...automatedConditions.slice(index + 1, automatedConditions.length)]
    );
  };

  const handleConditionGroupChange = (value, index, groupIndex, event) => {
    const updatedField = getUpdatedField(value, event);
    setConditions([
      ...automatedConditions.slice(0, index),
      Object.assign(automatedConditions[index], {
        ['group']: [
          ...automatedConditions[index]['group'].slice(0, groupIndex),
          Object.assign(automatedConditions[index]['group'][groupIndex], updatedField),
          ...automatedConditions[index]['group'].slice(groupIndex + 1, automatedConditions[index]['group'].length)
        ]
      }),
      ...automatedConditions.slice(index + 1, automatedConditions.length)]
    );
  };

  const conditionRows = automatedConditions.map((condition, index) => {
    if (condition.isGroup) {
      return (
        <React.Fragment key={index}>
          <ConcatenationCondition
            index={index}
            isGroup={false}
            onElementChange={handleConditionChange}
            value={condition.addCondition}
          />
          <div className="group-wrapper">
            <h4 className="group-title">Condition Group: <span onClick={() => removeCondition(index)}>
              <Icon source={DeleteMajorMonotone}/>
            </span>
            </h4>
            {condition.group.map((item, groupIndex) => {
              return (<ConditionRow
                storeId={+storeId}
                api={api}
                key={index + '_' + groupIndex}
                condition={item}
                isGroup={true}
                index={index}
                groupIndex={groupIndex}
                length={condition.group.length}
                onElementChange={handleConditionGroupChange}
                onRemove={removeConditionFromGroup}
              />);
            })}
            <div className="group-actions-wrapper">
              <Button
                onClick={() => addConditionForGroup(index)}
                children="Add Condition"
              />
            </div>
          </div>
        </React.Fragment>);
    } else {
      return (<ConditionRow
        storeId={+storeId}
        api={api}
        key={index}
        index={index}
        condition={condition}
        length={automatedConditions.length}
        onElementChange={handleConditionChange}
        onRemove={removeCondition}
      />);
    }
  });

  return (
    <div className="automated-builder">
      {conditionRows}
      <div className="actions-wrapper">
        <Button onClick={addCondition}>Add Condition</Button>
        <Button onClick={addConditionGroup} children="Add Condition Group"/>
      </div>
    </div>
  );
};

AutomatedBuilder.propTypes = {
  storeId: PropTypes.number,
  api: PropTypes.object,
  automatedConditions: PropTypes.array.isRequired,
  setCondition: PropTypes.func.isRequired,
};

export default AutomatedBuilder;
