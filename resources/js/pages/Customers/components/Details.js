import React from "react";
import PropTypes from 'prop-types';
import GeneralInfo from "./GeneralInfo";
import CustomerRewards from './CustomerRewards';
import RewardsHistory from './RewardsHistory';
import OrdersHistory from './OrdersHistory';
import {PERMISSIONS, ROLES} from "../../../constants";

const Details = ({customer, handlePopup, handleCustomerChange, handleRewardCancel}) => {
  const showCustomerRewards = () => {
    if (window.user) {
      if (window.user.hasRole(ROLES.admin)
        || window.user.hasPermission(PERMISSIONS.rewardProgram)
        || window.user.hasPermission(PERMISSIONS.staffAccounts)) {
        return true
      }
      return window.user.hasPermission('Edit customer point');
    }
    return false;
  };

  return (
    <div>
      <GeneralInfo customer={customer} handleNotesChange={handleCustomerChange}/>
      { showCustomerRewards() &&
      <CustomerRewards handlePopup={handlePopup} rewardPoints={customer.reward_points} notes={customer.reward_points_notes}/>
      }
      <RewardsHistory rewards={customer.rewards} onCancel={handleRewardCancel} handlePopup={handlePopup} />
      <OrdersHistory orders={customer.orders}/>
    </div>
  );
};

Details.propTypes = {
  customer: PropTypes.object.isRequired,
  handlePopup: PropTypes.func.isRequired,
  handleCustomerChange: PropTypes.func.isRequired,
  handleRewardCancel: PropTypes.func.isRequired,
};

export default Details;

